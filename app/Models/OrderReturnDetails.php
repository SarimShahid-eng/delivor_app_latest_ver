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

/** Line of an expiry return (table: order_return_details). */
// GRK AFRIDI
class OrderReturnDetails extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'order_return_details';

    public function products(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'item_id');
    }

    public function orderReturn(): BelongsTo
    {
        return $this->belongsTo(OrderReturn::class, 'order_id');
    }
}
