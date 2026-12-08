<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Order line (table: order_details). item_id -> products.id */
// GRK AFRIDI
class OrdersDetails extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'order_details';

    public function products(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'item_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Orders::class, 'order_id');
    }
}
