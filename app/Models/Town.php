<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Town on a route (table: town). town.rout_id -> regions.id */
// GRK AFRIDI
class Town extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'town';

    public function rout(): BelongsTo
    {
        return $this->belongsTo(Regions::class, 'rout_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customers::class, 'town_id');
    }
}
