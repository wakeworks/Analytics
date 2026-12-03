<?php

namespace WakeWorks\Analytics;

class Analytics {

    private $analytics_log;

    private bool $disabled = false;

    public function setAnalyticsLog($analyticsLog): void {
        $this->analytics_log = $analyticsLog;
    }

    public function getAnalyticsLog() {
        return $this->analytics_log;
    }

    public function disable(): void {
        $this->disabled = true;
    }

    public function enable(): void {
        $this->disabled = false;
    }

    public function isDisabled() {
        return $this->disabled;
    }
}