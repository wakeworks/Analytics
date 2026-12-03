<?php

namespace WakeWorks\Analytics\Forms;

use SilverStripe\Subsites\State\SubsiteState;
use Override;
use SilverStripe\Forms\FieldGroup;
use WakeWorks\Analytics\Controllers\AnalyticsController;
use SilverStripe\Forms\FormField;
use SilverStripe\ORM\DataObject;
use SilverStripe\ORM\Queries\SQLSelect;
use WakeWorks\Analytics\Extensions\SubsitesExtension;
use WakeWorks\Analytics\Models\AnalyticsLog;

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
        $table = DataObject::getSchema()->tableName(AnalyticsLog::class);
        $query = new SQLSelect();
        $query->setFrom("\"{$table}\"");
        if($unique) {
            $query->addWhere("\"{$table}\".\"IsFirstVisit\" = 1");
        }

        if($this->days) {
            $query->addWhere(["\"{$table}\".\"Date\" >= ?" => date('Y-m-d', strtotime("-{$this->days} days"))]);
        }

        // Check for extensions
        if(AnalyticsLog::has_extension(SubsitesExtension::class)) {
            $currentId = SubsiteState::singleton()->getSubsiteId();
            if($currentId) {
                $query->addWhere("\"{$table}\".\"SubsiteID\" = {$currentId}");
            } else {
                $query->addWhere("\"{$table}\".\"SubsiteID\" = 0 OR \"{$table}\".\"SubsiteID\" IS NULL");
            }
        }

        return $query;
    }
}
