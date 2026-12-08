<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\SoftDeletes;

/** Legacy locations table (table: locations). */
// GRK AFRIDI
class Locations extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'locations';
}
