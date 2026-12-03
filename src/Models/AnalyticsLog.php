<?php

namespace WakeWorks\Analytics\Models;

use SilverStripe\CMS\Model\SiteTree;
use SilverStripe\Control\HTTPRequest;
use SilverStripe\Control\HTTPResponse;
use SilverStripe\ORM\DataObject;

class AnalyticsLog extends DataObject {

    private static string $table_name = 'AnalyticsLog';

    private static array $db = [
        'Date' => 'Date',
        'OSName' => 'Varchar(255)',
        'OSVersion' => 'Varchar(255)',
        'BrowserName' => 'Varchar(255)',
        'BrowserVersion' => 'Varchar(255)',
        'DeviceType' => 'Int',
        // First request of a visit: no referrer or a referrer from another site
        'IsFirstVisit' => 'Boolean',
        // Host of the external referrer of an entry ('' = direct). Only the domain is stored, never the URL.
        'ReferrerDomain' => 'Varchar(255)'
    ];

    private static array $has_one = [
        'Page' => SiteTree::class,
        'URL' => AnalyticsURL::class
    ];

    private static array $indexes = [
        'Date' => true
    ];

    public function processBeforeDelegate(HTTPRequest $request): void {
        $this->extend('updateProcessBeforeDelegate', $request);
    }

    public function processAfterDelegate(HTTPRequest $request, HTTPResponse $response): void {
        $this->extend('updateProcessAfterDelegate', $request, $response);
    }
}