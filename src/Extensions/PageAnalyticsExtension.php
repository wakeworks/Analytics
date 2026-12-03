<?php

namespace WakeWorks\Analytics\Extensions;

use NumberFormatter;
use SilverStripe\Core\Extension;
use SilverStripe\Forms\FieldList;
use SilverStripe\Forms\LiteralField;
use SilverStripe\i18n\i18n;
use SilverStripe\Model\ArrayData;
use SilverStripe\Model\List\ArrayList;
use SilverStripe\Security\Permission;
use WakeWorks\Analytics\Controllers\AnalyticsController;
use WakeWorks\Analytics\Stats\AnalyticsStats;

/**
 * Adds a "Statistics" tab to pages in the CMS: page views and entries of the last days,
 * compared to the period before, with a daily sparkline. Only aggregated counts are shown.
 */
class PageAnalyticsExtension extends Extension
{
    /**
     * Number of days shown in the tab
     */
    private static int $analytics_days = 30;

    /**
     * Set to false to hide the tab
     */
    private static bool $analytics_tab_enabled = true;

    private const SPARKLINE_WIDTH = 300;

    private const SPARKLINE_HEIGHT = 60;

    public function updateCMSFields(FieldList $fields): void
    {
        $page = $this->getOwner();
        if (!$page->config()->get('analytics_tab_enabled') || !$page->isInDB()) {
            return;
        }
        if (!Permission::check(AnalyticsController::config()->get('required_permission_codes'))) {
            return;
        }

        $fields->addFieldToTab('Root.Analytics', LiteralField::create('PageAnalytics', $this->renderPageAnalytics()));
        $fields->fieldByName('Root.Analytics')->setTitle(_t(self::class . '.TAB', 'Statistics'));
    }

    public function renderPageAnalytics(): string
    {
        $page = $this->getOwner();
        $days = max(1, (int) $page->config()->get('analytics_days'));
        $pageId = (int) $page->ID;

        $currentStart = AnalyticsStats::range_start($days);
        $current = AnalyticsStats::totals($currentStart, null, $pageId);
        $previous = AnalyticsStats::totals(AnalyticsStats::range_start($days, $days), $currentStart, $pageId);
        $daily = AnalyticsStats::daily_views($days, $pageId);

        return ArrayData::create([
            'Days' => $days,
            'Tiles' => ArrayList::create([
                $this->tile(_t(self::class . '.VIEWS', 'Page views'), $current['Views'], $previous['Views']),
                $this->tile(
                    _t(self::class . '.ENTRIES', 'Entries'),
                    $current['Visits'],
                    $previous['Visits'],
                    _t(self::class . '.ENTRIES_HELP', 'Visits that started on this page')
                ),
            ]),
            'HasViews' => array_sum($daily) > 0,
            'Sparkline' => $this->sparkline($daily),
            'SparklineWidth' => self::SPARKLINE_WIDTH,
            'SparklineHeight' => self::SPARKLINE_HEIGHT,
            'MaxPerDay' => $this->formatNumber(max($daily)),
            'FirstDay' => date('d.m.', strtotime(array_key_first($daily))),
            'AnalyticsLink' => AnalyticsController::singleton()->Link(),
        ])->renderWith('WakeWorks\\Analytics\\PageAnalytics')->forTemplate();
    }

    private function tile(string $label, int $current, int $previous, ?string $help = null): ArrayData
    {
        $delta = $previous > 0 ? (int) round(($current - $previous) / $previous * 100) : null;

        return ArrayData::create([
            'Label' => $label,
            'Help' => $help,
            'Value' => $this->formatNumber($current),
            'HasDelta' => $delta !== null,
            'Delta' => $delta === null ? null : ($delta >= 0 ? '+' : '−') . abs($delta) . ' %',
            'DeltaDirection' => $delta !== null && $delta < 0 ? 'down' : 'up',
        ]);
    }

    /**
     * Points of an SVG polyline and the closed area below it
     */
    private function sparkline(array $daily): ArrayData
    {
        $values = array_values($daily);
        $count = count($values);
        $max = max(1, max($values));
        $step = $count > 1 ? self::SPARKLINE_WIDTH / ($count - 1) : 0;
        $padding = 2;

        $points = [];
        foreach ($values as $i => $value) {
            $x = round($i * $step, 1);
            $y = round(self::SPARKLINE_HEIGHT - $padding - ($value / $max) * (self::SPARKLINE_HEIGHT - 2 * $padding), 1);
            $points[] = "{$x},{$y}";
        }

        $line = implode(' ', $points);
        $area = '0,' . self::SPARKLINE_HEIGHT . ' ' . $line . ' ' . self::SPARKLINE_WIDTH . ',' . self::SPARKLINE_HEIGHT;

        return ArrayData::create(['Line' => $line, 'Area' => $area]);
    }

    private function formatNumber(int $value): string
    {
        if (class_exists(NumberFormatter::class)) {
            $formatted = NumberFormatter::create(i18n::get_locale(), NumberFormatter::DECIMAL)->format($value);
            if ($formatted !== false) {
                return $formatted;
            }
        }
        return number_format($value, 0, ',', '.');
    }
}
