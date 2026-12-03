<?php

namespace WakeWorks\Analytics\Stats;

use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\Queries\SQLSelect;
use SilverStripe\Subsites\State\SubsiteState;
use WakeWorks\Analytics\Extensions\SubsitesExtension;
use WakeWorks\Analytics\Models\AnalyticsLog;

/**
 * Aggregated queries on the analytics log. Only counts are ever returned.
 *
 * A range of n days means the last n days including today.
 */
class AnalyticsStats
{
    public static function table(): string
    {
        return DataObject::getSchema()->tableName(AnalyticsLog::class);
    }

    /**
     * First day (Y-m-d) of a range of $days days, shifted back by $offsetDays
     */
    public static function range_start(int $days, int $offsetDays = 0): string
    {
        return date('Y-m-d', strtotime('-' . ($days - 1 + $offsetDays) . ' days'));
    }

    /**
     * Base query on the log table, restricted to the current subsite if subsites are used
     *
     * @param bool $visitsOnly Only entries (first request of a visit)
     * @param string|null $from First day (inclusive)
     * @param string|null $until Last day (exclusive)
     */
    public static function base_query(bool $visitsOnly = false, ?string $from = null, ?string $until = null): SQLSelect
    {
        $table = self::table();
        $query = SQLSelect::create();
        $query->setFrom("\"{$table}\"");

        if ($visitsOnly) {
            $query->addWhere("\"{$table}\".\"IsFirstVisit\" = 1");
        }
        if ($from !== null) {
            $query->addWhere(["\"{$table}\".\"Date\" >= ?" => $from]);
        }
        if ($until !== null) {
            $query->addWhere(["\"{$table}\".\"Date\" < ?" => $until]);
        }

        if (AnalyticsLog::has_extension(SubsitesExtension::class)) {
            $currentId = (int) SubsiteState::singleton()->getSubsiteId();
            if ($currentId) {
                $query->addWhere(["\"{$table}\".\"SubsiteID\" = ?" => $currentId]);
            } else {
                $query->addWhere("\"{$table}\".\"SubsiteID\" = 0 OR \"{$table}\".\"SubsiteID\" IS NULL");
            }
        }

        return $query;
    }

    /**
     * Page views and visits in the given period
     *
     * @return array{Views: int, Visits: int}
     */
    public static function totals(?string $from = null, ?string $until = null, ?int $pageId = null): array
    {
        $table = self::table();
        $query = self::base_query(false, $from, $until);
        $query->setSelect('COUNT(*) AS "Views"');
        $query->addSelect("SUM(CASE WHEN \"{$table}\".\"IsFirstVisit\" = 1 THEN 1 ELSE 0 END) AS \"Visits\"");
        if ($pageId !== null) {
            $query->addWhere(["\"{$table}\".\"PageID\" = ?" => $pageId]);
        }

        $row = $query->execute()->record() ?: [];

        return [
            'Views' => (int) ($row['Views'] ?? 0),
            'Visits' => (int) ($row['Visits'] ?? 0),
        ];
    }

    /**
     * Page views per day for the last $days days including today, days without views are 0
     *
     * @return array<string, int> Y-m-d => views
     */
    public static function daily_views(int $days, ?int $pageId = null): array
    {
        $table = self::table();
        $from = self::range_start($days);
        $query = self::base_query(false, $from);
        $query->setSelect("\"{$table}\".\"Date\"");
        $query->addSelect('COUNT(*) AS "Views"');
        $query->setGroupBy("\"{$table}\".\"Date\"");
        if ($pageId !== null) {
            $query->addWhere(["\"{$table}\".\"PageID\" = ?" => $pageId]);
        }
        $counts = $query->execute()->map();

        $result = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = date('Y-m-d', strtotime("-{$i} days"));
            $result[$day] = (int) ($counts[$day] ?? 0);
        }

        return $result;
    }
}
