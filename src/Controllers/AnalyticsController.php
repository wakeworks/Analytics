<?php

namespace WakeWorks\Analytics\Controllers;

use Override;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Security\PermissionProvider;
use WakeWorks\Analytics\Extensions\SubsitesExtension;
use WakeWorks\Analytics\Forms\AnalyticsHitsField;
use WakeWorks\Analytics\Forms\AnalyticsBrowserFamilyField;
use WakeWorks\Analytics\Forms\AnalyticsBrowserVersionField;
use WakeWorks\Analytics\Forms\AnalyticsDeviceField;
use WakeWorks\Analytics\Forms\AnalyticsOSField;
use WakeWorks\Analytics\Forms\AnalyticsPagesField;
use WakeWorks\Analytics\Forms\AnalyticsReferrerField;
use WakeWorks\Analytics\Forms\AnalyticsSummaryField;
use WakeWorks\Analytics\Models\AnalyticsLog;

class AnalyticsController extends LeftAndMain implements PermissionProvider {
    private static string $url_segment = 'analytics';

    private static string $menu_title  = 'Analytics';

    private static int $menu_priority = 0;

    private static string $menu_icon_class = 'font-icon-chart-pie';

    private static string $required_permission_codes = 'CMS_ACCESS_Analytics';

    private static array $allowed_actions = [
        'chartdata',
    ];

    /**
     * Fields whose data follows the selected date range.
     * The hits field filters on the client and always receives all data.
     */
    private static array $date_range_fields = [
        AnalyticsSummaryField::class,
        AnalyticsPagesField::class,
        AnalyticsReferrerField::class,
        AnalyticsDeviceField::class,
        AnalyticsBrowserFamilyField::class,
        AnalyticsBrowserVersionField::class,
        AnalyticsOSField::class,
    ];

    #[Override]
    protected function init() {
        parent::init();
    }

    public function AnalyticsForm(): Form {
        $fields = FieldList::create(FieldGroup::create(
            AnalyticsSummaryField::create(),
            AnalyticsHitsField::create(),
            AnalyticsPagesField::create(),
            AnalyticsReferrerField::create(),
            AnalyticsDeviceField::create(),
            AnalyticsBrowserFamilyField::create(),
            AnalyticsBrowserVersionField::create(),
            AnalyticsOSField::create()
        )->addExtraClass('analytics-form-field-group'));

        return Form::create($this, 'AnalyticsForm', $fields);
    }

    /**
     * Returns the chart data of all date range fields as JSON, e.g. admin/analytics/chartdata?days=30
     * (days=0 = all data)
     */
    public function chartdata(HTTPRequest $request): HTTPResponse {
        $days = max(0, (int) $request->getVar('days'));
        $data = [];
        foreach (static::config()->get('date_range_fields') as $fieldClass) {
            $field = Injector::inst()->create($fieldClass)->setDays($days);
            $data[$field->getSchemaComponent()] = $field->getChartData();
        }

        $response = HTTPResponse::create(json_encode($data, JSON_THROW_ON_ERROR));
        $response->addHeader('Content-Type', 'application/json');
        return $response;
    }

    #[Override]
    public function providePermissions() {
        return [
            static::config()->get('required_permission_codes') => [
                'name' => _t(
                    'SilverStripe\\CMS\\Controllers\\CMSMain.ACCESS',
                    "Access to '{title}' section",
                    ['title' => static::menu_title()]
                ),
                'category' => _t('SilverStripe\\Security\\Permission.CMS_ACCESS_CATEGORY', 'CMS Access'),
                'help' => _t(
                    self::class.'.ACCESS_HELP',
                    'Allow viewing of the analytics section.'
                )
            ]
        ];
    }

    public function subsiteCMSShowInMenu() {
        return AnalyticsLog::has_extension(SubsitesExtension::class);
    }
}