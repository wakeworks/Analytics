<?php

namespace WakeWorks\Analytics\Forms;

use Override;
use WakeWorks\Analytics\Stats\AnalyticsStats;

/**
 * Where visits come from: domain of the referring site or direct/unknown
 */
class AnalyticsReferrerField extends AnalyticsField
{
    protected $schemaComponent = 'AnalyticsReferrerField';

    public function __construct(?string $title = null) {
        if(!$title) {
            $title = _t(self::class . '.TITLE', 'Referrers');
        }
        $this->addExtraClass('analytics-referrer-field');
        parent::__construct($title);
    }

    #[Override]
    public function getChartData(): array
    {
        $table = AnalyticsStats::table();
        $query = parent::createSQLSelect(true);
        $query->setSelect("\"{$table}\".\"ReferrerDomain\"");
        $query->addSelect('COUNT(*) AS "Count"');
        $query->setGroupBy("\"{$table}\".\"ReferrerDomain\"");

        $direct = _t(self::class . '.DIRECT', 'Direct / unknown');
        $map = [];
        foreach($query->execute() as $record) {
            $domain = (string) reset($record);
            $label = $domain !== '' ? $domain : $direct;
            $map[$label] = ($map[$label] ?? 0) + (int) next($record);
        }

        arsort($map);

        return array_slice($map, 0, 20, true);
    }
}
