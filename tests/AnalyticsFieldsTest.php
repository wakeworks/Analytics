<?php

use SilverStripe\Core\Config\Config;
use SilverStripe\Dev\FunctionalTest;
use WakeWorks\Analytics\Forms\AnalyticsBrowserField;
use WakeWorks\Analytics\Forms\AnalyticsBrowserFamilyField;
use WakeWorks\Analytics\Forms\AnalyticsBrowserVersionField;
use WakeWorks\Analytics\Forms\AnalyticsDeviceField;
use WakeWorks\Analytics\Forms\AnalyticsHitsField;
use WakeWorks\Analytics\Forms\AnalyticsOSField;
use WakeWorks\Analytics\Forms\AnalyticsPagesField;
use WakeWorks\Analytics\Forms\AnalyticsReferrerField;
use WakeWorks\Analytics\Forms\AnalyticsSummaryField;
use WakeWorks\Analytics\Stats\AnalyticsStats;
use WakeWorks\Analytics\Models\AnalyticsLog;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\Queries\SQLUpdate;
use WakeWorks\Analytics\Middlewares\AnalyticsProcessorMiddleware;

class AnalyticsFieldsTest extends FunctionalTest
{
    protected $usesDatabase = true;

    protected static $fixture_file = 'AnalyticsFieldsTest.yml';

    private $user_agents = [
        // Chrome 60
        'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/60.0.3112.113 Safari/537.36',
        // Firefox 7
        'Mozilla/5.0 (Windows NT 5.1; rv:7.0.1) Gecko/20100101 Firefox/7.0.1',
        // Firefox 54
        'Mozilla/5.0 (Windows NT 6.1; WOW64; rv:54.0) Gecko/20100101 Firefox/54.0',
        // IE 9
        'Mozilla/4.0 (compatible; MSIE 9.0; Windows NT 6.1)',
        // Safari 9 on iPad
        'Mozilla/5.0 (iPad; CPU OS 9_3_2 like Mac OS X) AppleWebKit/601.1.46 (KHTML, like Gecko) Version/9.0 Mobile/13F69 Safari/601.1',
        // Chrome 91 on Android
        'Mozilla/5.0 (Linux; Android 10; Android SDK built for x86) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.120 Mobile Safari/537.36'
    ];

    public function setUp(): void {
        parent::setUp();

        $homePage = $this->objFromFixture('Page', 'home');
        $homePage->publishRecursive();
        $this->get('home');

        Config::modify()->set(AnalyticsProcessorMiddleware::class, 'image_verification', false);

        foreach($this->user_agents as $userAgent) {
            $_SERVER['HTTP_USER_AGENT'] = $userAgent;
            $this->session()->clearAll();
            $this->get('home');
        }
    }

    public function testBrowserField() {
        $result = AnalyticsBrowserField::create()->getSchemaStateDefaults()['chartData'];

        $this->assertEquals([
            'Chrome' => 1,
            'Firefox' => 2,
            'Internet Explorer' => 1,
            'Mobile Safari' => 1,
            'Chrome Mobile' => 1
        ], $result);
    }

    public function testBrowserFamilyField() {
        $result = AnalyticsBrowserFamilyField::create()->getChartData();

        // Chrome + Chrome Mobile => Chrome, Firefox 7 + 54 => Firefox, Mobile Safari => Safari
        $this->assertSame([
            'Chrome' => 2,
            'Firefox' => 2,
            'Internet Explorer' => 1,
            'Safari' => 1
        ], $this->sortByCountThenName($result));
    }

    public function testBrowserFamilyFieldEdgeIsOwnFamily() {
        $table = DataObject::getSchema()->tableName(AnalyticsLog::class);
        SQLUpdate::create("\"{$table}\"", ["\"BrowserName\"" => 'PS'])
            ->addWhere(["\"BrowserName\" = ?" => 'IE'])
            ->execute();

        $result = AnalyticsBrowserFamilyField::create()->getChartData();
        $this->assertSame(1, $result['Microsoft Edge']);
        $this->assertArrayNotHasKey('Internet Explorer', $result);
    }

    private function sortByCountThenName(array $map): array {
        uksort($map, fn ($a, $b) => [$map[$b], $a] <=> [$map[$a], $b]);
        return $map;
    }

    public function testBrowserVersionField() {
        $result = AnalyticsBrowserVersionField::create()->getSchemaStateDefaults()['chartData'];

        $this->assertEquals([
            'Chrome 60.0' => 1,
            'Firefox 7.0' => 1,
            'Firefox 54.0' => 1,
            'Internet Explorer 9.0' => 1,
            'Mobile Safari 9.0' => 1,
            'Chrome Mobile 91.0' => 1
        ], $result);
    }

    public function testDeviceField() {
        $result = AnalyticsDeviceField::create()->getSchemaStateDefaults()['chartData'];

        $this->assertEquals([
            'desktop' => 4,
            'tablet' => 1,
            'smartphone' => 1
        ], $result);
    }

    public function testOSField() {
        $result = AnalyticsOSField::create()->getSchemaStateDefaults()['chartData'];

        $this->assertEquals([
            'Windows' => 4,
            'iOS' => 1,
            'Android' => 1
        ], $result);
    }

    public function testHitsField() {
        $result = AnalyticsHitsField::create()->getSchemaStateDefaults()['chartData'];

        $this->assertEquals([
            'Hits' => [
                'Start' => date('Y-m-d'),
                'End' => date('Y-m-d'),
                'Days' => [
                    date('Y-m-d') => 6
                ]
            ],
            'Unique' => [
                'Start' => date('Y-m-d'),
                'End' => date('Y-m-d'),
                'Days' => [
                    date('Y-m-d') => 6
                ]
            ]
        ], $result);
    }

    /**
     * Moves the logs of the first two user agents (Chrome 60, Firefox 7) 100 days into the past
     */
    private function ageFirstTwoLogs(): void {
        $table = DataObject::getSchema()->tableName(AnalyticsLog::class);
        $ids = AnalyticsLog::get()->sort('ID')->limit(2)->column('ID');
        SQLUpdate::create("\"{$table}\"", ["\"Date\"" => date('Y-m-d', strtotime('-100 days'))])
            ->addWhere(["\"ID\" IN (?, ?)" => $ids])
            ->execute();
    }

    public function testFieldsRespectDateRange() {
        $this->ageFirstTwoLogs();

        $this->assertEquals([
            'Firefox' => 1,
            'Internet Explorer' => 1,
            'Mobile Safari' => 1,
            'Chrome Mobile' => 1
        ], AnalyticsBrowserField::create()->setDays(30)->getChartData());

        $this->assertEquals([
            'desktop' => 2,
            'tablet' => 1,
            'smartphone' => 1
        ], AnalyticsDeviceField::create()->setDays(30)->getChartData());

        $this->assertEquals([
            'Windows' => 2,
            'iOS' => 1,
            'Android' => 1
        ], AnalyticsOSField::create()->setDays(30)->getChartData());

        $this->assertSame(4, (int) AnalyticsPagesField::create()->setDays(30)->getChartData()['Pages'][0]['Count']);

        // Covering the aged logs includes them again
        $this->assertSame(6, array_sum(AnalyticsDeviceField::create()->setDays(365)->getChartData()));
        // 0 = all data
        $this->assertSame(6, array_sum(AnalyticsDeviceField::create()->setDays(0)->getChartData()));
    }

    public function testChartDataEndpoint() {
        $this->ageFirstTwoLogs();

        $this->logOut();
        $response = $this->get('admin/analytics/chartdata?days=30');
        // Redirects to the login form instead of returning data
        $this->assertStringNotContainsString('application/json', (string) $response->getHeader('Content-Type'));
        $this->assertStringNotContainsString('AnalyticsDeviceField', (string) $response->getBody());

        $this->logInWithPermission('ADMIN');
        $response = $this->get('admin/analytics/chartdata?days=30');
        $this->assertSame(200, $response->getStatusCode(), substr(strip_tags((string) $response->getBody()), 0, 600));
        $this->assertStringContainsString('application/json', $response->getHeader('Content-Type'));

        $data = json_decode($response->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertEqualsCanonicalizing(
            ['AnalyticsSummaryField', 'AnalyticsPagesField', 'AnalyticsReferrerField', 'AnalyticsDeviceField', 'AnalyticsBrowserFamilyField', 'AnalyticsBrowserVersionField', 'AnalyticsOSField'],
            array_keys($data)
        );
        $this->assertSame(4, array_sum($data['AnalyticsDeviceField']));

        $all = json_decode($this->get('admin/analytics/chartdata?days=0')->getBody(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame(6, array_sum($all['AnalyticsDeviceField']));
    }

    public function testReferrerField() {
        $table = DataObject::getSchema()->tableName(AnalyticsLog::class);
        $ids = AnalyticsLog::get()->sort('ID')->limit(2)->column('ID');
        SQLUpdate::create("\"{$table}\"", ["\"ReferrerDomain\"" => 'google.com'])
            ->addWhere(["\"ID\" IN (?, ?)" => $ids])
            ->execute();

        $direct = _t(AnalyticsReferrerField::class . '.DIRECT', 'Direct / unknown');
        $this->assertSame([$direct => 4, 'google.com' => 2], AnalyticsReferrerField::create()->getChartData());
    }

    public function testSummaryField() {
        $this->ageFirstTwoLogs();

        $this->assertSame([
            'Days' => 30,
            'Current' => ['Views' => 4, 'Visits' => 4],
            'Previous' => ['Views' => 0, 'Visits' => 0],
        ], AnalyticsSummaryField::create()->setDays(30)->getChartData());

        // The aged logs (100 days ago) fall into the 90 days before the last 90 days
        $this->assertSame([
            'Days' => 90,
            'Current' => ['Views' => 4, 'Visits' => 4],
            'Previous' => ['Views' => 2, 'Visits' => 2],
        ], AnalyticsSummaryField::create()->setDays(90)->getChartData());

        $this->assertSame([
            'Days' => 0,
            'Current' => ['Views' => 6, 'Visits' => 6],
            'Previous' => null,
        ], AnalyticsSummaryField::create()->getChartData());
    }

    public function testDailyViewsPerPage() {
        $page = $this->objFromFixture('Page', 'home');
        $daily = AnalyticsStats::daily_views(30, $page->ID);

        $this->assertCount(30, $daily);
        $this->assertSame(6, $daily[date('Y-m-d')]);
        $this->assertSame(date('Y-m-d', strtotime('-29 days')), array_key_first($daily));
        $this->assertSame(0, array_sum(AnalyticsStats::daily_views(30, $page->ID + 1000)));
    }

    public function testPageStatisticsTab() {
        $page = $this->objFromFixture('Page', 'home');

        $this->logInWithPermission('CMS_ACCESS_Analytics');
        $tab = $page->getCMSFields()->fieldByName('Root.Analytics');
        $this->assertNotNull($tab, 'Statistics tab is shown with analytics permission');
        $html = $tab->fieldByName('PageAnalytics')->getContent();
        $this->assertStringContainsString('page-analytics__sparkline', $html);
        $this->assertMatchesRegularExpression('#page-analytics__value">\s*6\s*<#', $html);

        $this->logInWithPermission('CMS_ACCESS_CMSMain');
        $this->assertNull($page->getCMSFields()->fieldByName('Root.Analytics'), 'No tab without analytics permission');
    }
}
