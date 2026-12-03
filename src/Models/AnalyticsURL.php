<?php

namespace WakeWorks\Analytics\Models;

use SilverStripe\ORM\DataObject;

class AnalyticsURL extends DataObject {

    private static string $table_name = 'AnalyticsURL';

    private static array $db = [
        'URL' => 'Varchar(4096)'
    ];

    public static function find_or_create($url) {
        $existing = AnalyticsURL::get()->filter(['URL' => $url])->first();

        if(!$existing) {
            $newUrl = AnalyticsURL::create();
            $newUrl->URL = $url;
            $newUrl->write();
            return $newUrl;
        }
        return $existing;
    }
}