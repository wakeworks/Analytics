<?php

namespace WakeWorks\Analytics\Forms;

use Override;
use DeviceDetector\DeviceDetector;
use DeviceDetector\Parser\Client\Browser;
use SilverStripe\ORM\DataObject;
use WakeWorks\Analytics\Models\AnalyticsLog;

/**
 * Browsers grouped by family, e.g. Chrome, Chrome Mobile and Chrome Mobile iOS => Chrome
 */
class AnalyticsBrowserFamilyField extends AnalyticsField
{
    protected $schemaComponent = 'AnalyticsBrowserFamilyField';

    /**
     * Families shown differently than DeviceDetector groups them
     * (it counts Microsoft Edge as Internet Explorer).
     */
    private static array $family_overrides = [
        'PS' => 'Microsoft Edge',
    ];

    public function __construct(?string $title = null) {
        if(!$title) {
            $title = _t(self::class . '.TITLE', 'Browser families');
        }
        $this->addExtraClass('analytics-browser-family-field');
        parent::__construct($title);
    }

    #[Override]
    public function getChartData(): array
    {
        return $this->getFamilies();
    }

    private function getFamilies(): array {
        $table = DataObject::getSchema()->tableName(AnalyticsLog::class);
        $query = parent::createSQLSelect(true);
        $query->setSelect("\"{$table}\".\"BrowserName\"");
        $query->addSelect("COUNT(*) as Count");
        $query->setGroupBy("\"{$table}\".\"BrowserName\"");

        $overrides = static::config()->get('family_overrides');
        $browsers = Browser::getAvailableBrowsers();

        $map = [];
        foreach($query->execute() as $record) {
            $shortName = (string) reset($record);
            $count = (int) next($record);
            $family = $overrides[$shortName]
                ?? Browser::getBrowserFamily($shortName)
                ?? $browsers[$shortName]
                ?? DeviceDetector::UNKNOWN;
            $map[$family] = ($map[$family] ?? 0) + $count;
        }

        arsort($map);

        return array_slice($map, 0, 20, true);
    }
}
