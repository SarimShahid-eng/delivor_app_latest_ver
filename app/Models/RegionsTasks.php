<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

/** Pivot row between regions and tasks (table: regions_tasks). */
// GRK AFRIDI
class RegionsTasks extends LegacyModel
{
    protected $table = 'regions_tasks';
}
