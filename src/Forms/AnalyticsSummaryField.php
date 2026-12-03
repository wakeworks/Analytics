<?php

namespace WakeWorks\Analytics\Forms;

use Override;
use WakeWorks\Analytics\Stats\AnalyticsStats;

/**
 * Key figures of the selected range (page views, visits, pages per visit),
 * compared to the period of the same length before it.
 */
class AnalyticsSummaryField extends AnalyticsField
{
    protected $schemaComponent = 'AnalyticsSummaryField';

    public function __construct(?string $title = null) {
        if(!$title) {
            $title = _t(self::class . '.TITLE', 'Overview');
        }
        $this->addExtraClass('analytics-summary-field');
        parent::__construct($title);
    }

    #[Override]
    public function getChartData(): array
    {
        $days = (int) $this->getDays();
        if(!$days) {
            return [
                'Days' => 0,
                'Current' => AnalyticsStats::totals(),
                'Previous' => null,
            ];
        }

        $currentStart = AnalyticsStats::range_start($days);
        return [
            'Days' => $days,
            'Current' => AnalyticsStats::totals($currentStart),
            'Previous' => AnalyticsStats::totals(AnalyticsStats::range_start($days, $days), $currentStart),
        ];
    }
}
