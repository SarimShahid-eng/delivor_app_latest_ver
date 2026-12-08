<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

/** Mobile app version gate (table: android_versions). */
// GRK AFRIDI
class AndroidVersion extends LegacyModel
{
    protected $table = 'android_versions';
}
