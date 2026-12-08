<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Customer / pharmacy (table: customers).
 *
 * Every customer has a mobile-app login in `users` (customers.u_id -> users.id),
 * belongs to a route (region_id -> regions.id) and a town (town_id -> town.id).
 */
// GRK AFRIDI
class Customers extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'customers';

    /** Route (the app calls regions "Routs"). */
    public function regions(): BelongsTo
    {
        return $this->belongsTo(Regions::class, 'region_id');
    }

    public function town(): BelongsTo
    {
        return $this->belongsTo(Town::class, 'town_id');
    }

    /** Mobile app login account. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'u_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Orders::class, 'customer_id');
    }

    public function orderReturns(): HasMany
    {
        return $this->hasMany(OrderReturn::class, 'customer_id');
    }

    /** Booked (invoiced) orders, linked by customer_code. */
    public function bookedOrders(): HasMany
    {
        return $this->hasMany(BookedOrder::class, 'customer_code', 'customer_code');
    }

    /** Pivot: customers_groups (customers_id, groups_id). */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(Groups::class, 'customers_groups', 'customers_id', 'groups_id');
    }
}
