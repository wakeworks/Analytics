<?php

namespace WakeWorks\Analytics\Controllers;

use Override;
use SilverStripe\Admin\LeftAndMain;
use SilverStripe\Forms\FieldGroup;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\Form;
use SilverStripe\Security\PermissionProvider;
use WakeWorks\Analytics\Extensions\SubsitesExtension;
use WakeWorks\Analytics\Forms\AnalyticsHitsField;
use WakeWorks\Analytics\Forms\AnalyticsBrowserField;
use WakeWorks\Analytics\Forms\AnalyticsBrowserVersionField;
use WakeWorks\Analytics\Forms\AnalyticsDeviceField;
use WakeWorks\Analytics\Forms\AnalyticsOSField;
use WakeWorks\Analytics\Forms\AnalyticsPagesField;
use WakeWorks\Analytics\Models\AnalyticsLog;

class AnalyticsController extends LeftAndMain implements PermissionProvider {
    private static string $url_segment = 'analytics';

    private static string $menu_title  = 'Analytics';

    private static int $menu_priority = 0;

    private static string $menu_icon_class = 'font-icon-chart-pie';

    private static string $required_permission_codes = 'CMS_ACCESS_Analytics';

    #[Override]
    protected function init() {
        parent::init();
    }

    public function AnalyticsForm(): Form {
        $fields = FieldList::create(FieldGroup::create(
            AnalyticsHitsField::create(),
            AnalyticsPagesField::create(),
            AnalyticsDeviceField::create(),
            AnalyticsBrowserField::create(),
            AnalyticsBrowserVersionField::create(),
            AnalyticsOSField::create()
        )->addExtraClass('analytics-form-field-group'));

        return Form::create($this, 'AnalyticsForm', $fields);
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