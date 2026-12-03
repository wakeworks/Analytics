<?php

namespace WakeWorks\Analytics\Middlewares;

use AnalyticsGarbageCollectionTask;
use SilverStripe\Control\Director;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\Middleware\HTTPMiddleware;
use DeviceDetector\DeviceDetector;
use SilverStripe\Admin\AdminRootController;
use SilverStripe\PolyExecution\PolyOutput;
use Symfony\Component\Console\Input\ArrayInput;
use WakeWorks\Analytics\Models\AnalyticsLog;
use SilverStripe\Core\Config\Configurable;
use SilverStripe\Core\Injector\Injector;
use WakeWorks\Analytics\Analytics;
use WakeWorks\Analytics\Models\AnalyticsURL;
use Psr\SimpleCache\CacheInterface;
use SilverStripe\Security\Permission;
use SilverStripe\Security\Security;
use WakeWorks\Analytics\Cache\DeviceDetectorCache;
use WakeWorks\Analytics\Models\AnalyticsVerification;

class AnalyticsProcessorMiddleware implements HTTPMiddleware {
    use Configurable;

    private static bool $enabled = true;

    private static bool $image_verification = false;

    private static int $preserve_for_days = 365;

    private static int $gc_divisor = 0;

    /**
     * Further hosts of this site (e.g. other domains of a multi domain setup), a referrer from them
     * does not start a new visit. The host of the request and of the base URL are always internal.
     */
    private static array $internal_hosts = [];

    public function process(HTTPRequest $request, callable $delegate)
    {
        if(!$this->config()->get('enabled')) {
            return $delegate($request);
        }

        $analytics = Injector::inst()->get(Analytics::class);
        $analytics->enable();
        $analytics->setAnalyticsLog(AnalyticsLog::create());

        if(is_int($this->config()->get('gc_divisor')) && $this->config()->get('gc_divisor') > 0) {
            $randomNumber = mt_rand(1, $this->config()->get('gc_divisor'));
            if($randomNumber === 1) {
                (AnalyticsGarbageCollectionTask::create())->run(
                    new ArrayInput([]),
                    PolyOutput::create(PolyOutput::FORMAT_HTML, PolyOutput::VERBOSITY_SILENT)
                );
            }
        }

        $insertImageTracking = (bool) $this->config()->get('image_verification');

        $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? '';

        $deviceDetector = new DeviceDetector($userAgent);
        $deviceDetector->setCache(new DeviceDetectorCache(Injector::inst()->get(CacheInterface::class . '.analytics')));
        $deviceDetector->parse();

        /**
         * If the UserAgent is detected as a bot, we don't write it into the DB for efficiency, because the storage amount can get quiet high with bots enabled.
         * If the Browser can't be detected, the client is with high probability also a bot.
         */
        if($deviceDetector->isBot() || $deviceDetector->getClient('name') === DeviceDetector::UNKNOWN || !$deviceDetector->getClient('name')) {
            return $delegate($request);
        }

        if ($request->getVar('CMSPreview') === '1' || $request->getVar('stage') !== null) {
            $analytics->disable();
        }

        $currentModel = $analytics->getAnalyticsLog();
        $currentModel->Date = date('Y-m-d');

        $currentModel->OSName = $deviceDetector->getOs('short_name') ?? null;
        $currentModel->OSVersion = $deviceDetector->getOs('version') ?? null;
        $currentModel->BrowserName = $deviceDetector->getClient('short_name') ?? null;
        $currentModel->BrowserVersion = $deviceDetector->getClient('version') ?? null;
        $currentModel->DeviceType = $deviceDetector->getDevice() ?? -1;

        $currentModel->processBeforeDelegate($request);

        $response = $delegate($request);

        $url = $request->getURL();

        if($this->isAdminUrl($url) ||
           $this->isBlockedUrl($url) ||
           !$this->isAllowedStatusCode($response->getStatusCode()) ||
           $this->userHasCMSAccess() ||
           $analytics->isDisabled()) {
            return $response;
        }

        // URLs can change after delegation (e.g. null to home), set after
        if (!$currentModel->URLID) {
            $currentModel->URLID = AnalyticsURL::find_or_create($url)->ID;
        }

        $currentModel->processAfterDelegate($request, $response);

        // No cookie/session: a request is the entry of a visit if it doesn't come from this site
        $referrerDomain = $this->getExternalReferrerDomain($request);
        if($referrerDomain !== null) {
            $currentModel->IsFirstVisit = true;
            $currentModel->ReferrerDomain = $referrerDomain;
        }

        if($insertImageTracking) {
            $contentTypeHeader = strtolower((string) $response->getHeader('Content-Type'));
            if(str_contains($contentTypeHeader, 'text/html')) {
                $uuid = AnalyticsVerification::generate_and_write($currentModel)->UUID;
                $img = '<img src="/_analytics/imageverification/' . urlencode((string) $uuid) . '" style="position: absolute; visibility: hidden;" alt="" />' . "\n";

                // This is taken from Requirements_Backend
                $newBody = preg_replace(
                    '/(<\/body[^>]*>)/i',
                    addcslashes($img, '\\$') . '\\1',
                    (string) $response->getBody()
                );
                $response->setBody($newBody);
            }
        } else {
            $currentModel->write();
        }

        return $response;
    }

    /**
     * Host of the referrer if the request is the entry of a visit: '' without referrer (direct),
     * the (normalised) host for external referrers, null for navigation within this site.
     */
    public function getExternalReferrerDomain(HTTPRequest $request): ?string
    {
        $referrer = (string) $request->getHeader('Referer');
        $referrerHost = $referrer !== '' ? parse_url($referrer, PHP_URL_HOST) : null;
        if(!is_string($referrerHost) || $referrerHost === '') {
            return '';
        }

        $referrerHost = self::normalise_host($referrerHost);
        $internalHosts = array_map(
            self::normalise_host(...),
            array_merge(
                [(string) $request->getHeader('Host'), (string) parse_url(Director::absoluteBaseURL(), PHP_URL_HOST)],
                (array) $this->config()->get('internal_hosts')
            )
        );

        return in_array($referrerHost, $internalHosts, true) ? null : $referrerHost;
    }

    /**
     * Lower case, without port and leading "www."
     */
    public static function normalise_host(string $host): string
    {
        $host = strtolower(trim($host));
        $host = (string) preg_replace('/:\d+$/', '', $host);
        return (string) preg_replace('/^www\./', '', $host);
    }

    public function isAdminUrl($url): bool
    {
        if (class_exists(AdminRootController::class)) {
            $adminUrl = AdminRootController::config()->get('url_base');
        } else {
            $adminUrl = 'admin';
        }

        return str_starts_with((string) $url, (string) $adminUrl);
    }

    public function isBlockedUrl($url): bool {
        return str_starts_with((string) $url, 'Security') && !str_starts_with((string) $url, 'Security/login') && strpos((string) $url, 'UserDefinedFormController/ping');
    }

    public function isAllowedStatusCode($statusCode): bool {
        return $statusCode >= 200 && $statusCode <= 204;
    }

    public function userHasCMSAccess() {
        $currentUser = Security::getCurrentUser();
        if (!$currentUser) {
            return false;
        }

        return Permission::checkMember($currentUser, 'CMS_ACCESS');
    }
}