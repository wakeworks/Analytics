<?php

namespace WakeWorks\Analytics\Extensions;

use SilverStripe\Core\Config\Config;
use SilverStripe\Control\Director;
use SilverStripe\Core\Extension;
use SilverStripe\Core\Injector\Injector;
use SilverStripe\Dev\DevelopmentAdmin;
use SilverStripe\Security\Security;
use WakeWorks\Analytics\Analytics;
use WakeWorks\Analytics\Middlewares\AnalyticsProcessorMiddleware;

class ControllerExtension extends Extension {
    public function onAfterInit(): void {
        if(!Config::inst()->get(AnalyticsProcessorMiddleware::class, 'enabled')) {
            return;
        }

        $analytics = Injector::inst()->get(Analytics::class);
        $currentModel = $analytics->getAnalyticsLog();

        // disable dev urls
        if($this->getOwner() instanceof DevelopmentAdmin) {
            $analytics->disable();
        }

        //disable /Security urls
        if($this->getOwner() instanceof Security) {
            $analytics->disable();
        }

        if(($currentPage = Director::get_current_page()) && $currentModel && $currentPage->exists()) {
            $currentModel->PageID = $currentPage->ID;
        }
    }
}