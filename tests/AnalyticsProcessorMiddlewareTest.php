<?php

use SilverStripe\Control\Director;
use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use WakeWorks\Analytics\Middlewares\AnalyticsProcessorMiddleware;
use WakeWorks\Analytics\Models\AnalyticsLog;

class AnalyticsProcessorMiddlewareTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $fixture_file = 'AnalyticsProcessorMiddlewareTest.yml';

    private $homePage = null;

    public function setUp(): void {
        parent::setUp();

        $this->homePage = $this->objFromFixture('Page', 'home');
        $this->homePage->publishRecursive();

        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'image_verification', false);

        $_SERVER['HTTP_USER_AGENT'] = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/60.0.3112.113 Safari/537.36';
    }

    public function testIgnorePages() {
        // 200
        $this->get($this->homePage->RelativeLink());

        // 302
        $this->get('admin/');

        // 404
        $this->get('definitelynotfoundihope/');

        // Ignore admin
        $this->logInWithPermission('ADMIN');
        $this->get('admin/pages');

        // Ignore Security ping
        $this->get('Security/ping');

        $this->logOut();
        $this->assertEquals(1, AnalyticsLog::get()->count());
    }

    public function testDisable() {
        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'enabled', false);
        $countBefore = AnalyticsLog::get()->count();

        // Call home
        $this->get('home');

        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'enabled', true);

        // Check if new log has been created
        $this->assertEquals($countBefore, AnalyticsLog::get()->count());
    }

    public function testVisitsAreDetectedByReferrer() {
        $countBefore = AnalyticsLog::get()->count();
        $link = $this->homePage->RelativeLink();
        $internalReferrer = Director::absoluteURL('/about-us/?q=1');

        // Direct entry (no referrer)
        $this->get($link);
        // Navigation within the site
        $this->get($link, null, ['Referer' => $internalReferrer]);
        $this->get($link, null, ['Referer' => $internalReferrer]);
        // Entry from another site, only the host is stored
        $this->get($link, null, ['Referer' => 'https://www.Google.com/search?q=secret+query']);
        // Configured alternative domain of this site
        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'internal_hosts', ['other-domain.example']);
        $this->get($link, null, ['Referer' => 'https://other-domain.example/page']);

        $this->assertSame(5, AnalyticsLog::get()->count() - $countBefore);

        $new = AnalyticsLog::get()->sort('ID', 'DESC')->limit(5)->toArray();
        $new = array_reverse($new);
        $this->assertEquals([true, false, false, true, false], array_map(fn ($log) => (bool) $log->IsFirstVisit, $new));
        $this->assertSame('', (string) $new[0]->ReferrerDomain);
        $this->assertNull($new[1]->ReferrerDomain);
        $this->assertSame('google.com', $new[3]->ReferrerDomain);
    }

    public function testNoSessionIsStarted() {
        $this->logOut();
        $this->get($this->homePage->RelativeLink());

        $this->assertNull($this->session()->get(AnalyticsProcessorMiddleware::class . 'Visited'));
        $this->assertEmpty($this->session()->getAll(), 'Tracking must not write to the session (no cookie)');
    }

    public function testNormaliseHost() {
        $this->assertSame('example.com', AnalyticsProcessorMiddleware::normalise_host('WWW.Example.com:8443'));
        $this->assertSame('sub.example.com', AnalyticsProcessorMiddleware::normalise_host('sub.example.com'));
    }

    public function testImageTracking() {
        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'image_verification', true);

        // Check if tracking code is inserted into html
        $body = $this->get('home')->getBody();
        $this->assertNotFalse(preg_match("/<img src=\"\\/_analytics\\/imageverification\\/(.*?)\"/", $body, $matches));
        $this->assertArrayHasKey(1, $matches);

        // Nothing is logged before the image has been loaded
        $countBefore = AnalyticsLog::get()->count();

        // Call verification url, works without session/cookie
        $this->logOut();
        $this->get('/_analytics/imageverification/' . $matches[1]);
        $this->assertSame($countBefore + 1, AnalyticsLog::get()->count());

        // The UUID can only be used once
        $this->get('/_analytics/imageverification/' . $matches[1]);
        $this->assertSame($countBefore + 1, AnalyticsLog::get()->count());
    }

    public function testGC() {
        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'gc_divisor', 1);
        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'preserve_for_days', 365);

        $countBefore = AnalyticsLog::get()->count();
        $this->get('home');
        // Nothing should be deleted yet
        $this->assertEquals($countBefore + 1, AnalyticsLog::get()->count());

        $model = AnalyticsLog::get()->first();
        $model->Date = date('Y-m-d', strtotime('-364 days'));
        $model->write();

        // Still nothing should be deleted
        $countBefore = AnalyticsLog::get()->count();
        $this->get('home');
        $this->assertEquals($countBefore + 1, AnalyticsLog::get()->count());

        $model->Date = date('Y-m-d', strtotime('-366 days'));
        $model->write();

        $countBefore = AnalyticsLog::get()->count();
        $this->get('home');
        // Check if one has been deleted
        $this->assertEquals($countBefore, AnalyticsLog::get()->count());
    }
}