<?php

namespace WakeWorks\Analytics\Forms;

use Override;
use SilverStripe\Forms\FieldGroup;
use WakeWorks\Analytics\Controllers\AnalyticsController;
use SilverStripe\Forms\FormField;
use SilverStripe\ORM\Queries\SQLSelect;
use WakeWorks\Analytics\Stats\AnalyticsStats;

class AnalyticsField extends FieldGroup
{
    protected $schemaDataType = FormField::SCHEMA_DATA_TYPE_CUSTOM;

    /**
     * Restrict the data to the last n days (null = all data)
     */
    protected ?int $days = null;

    public function __construct(?string $title = null) {
        $this->addExtraClass('analytics-field');
        $this->setFieldHolderTemplate(AnalyticsField::class);
        $this->setSmallFieldHolderTemplate(AnalyticsField::class);
        parent::__construct($title, []);
    }

    #[Override]
    public function getSchemaStateDefaults()
    {
        $state = parent::getSchemaStateDefaults();
        $state['className'] = self::class;
        $state['title'] = $this->Title();
        $state['chartData'] = $this->getChartData();
        $state['dataUrl'] = AnalyticsController::singleton()->Link('chartdata');
        return $state;
    }

    /**
     * Data passed to the react component, filtered by the current date range
     */
    public function getChartData(): array
    {
        return [];
    }

    public function setDays(?int $days): static
    {
        $this->days = $days > 0 ? $days : null;
        return $this;
    }

    public function getDays(): ?int
    {
        return $this->days;
    }

    public function createSQLSelect($unique = false): SQLSelect {
        $from = $this->days ? AnalyticsStats::range_start($this->days) : null;
        return AnalyticsStats::base_query((bool) $unique, $from);
    }
}
