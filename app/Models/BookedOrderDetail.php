<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Invoice line of a booked order (table: booked_order_details). */
// GRK AFRIDI
class BookedOrderDetail extends LegacyModel
{
    protected $table = 'booked_order_details';

    public function products(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_code', 'product_code');
    }

    public function booked_order(): BelongsTo
    {
        return $this->belongsTo(BookedOrder::class, 'invoice_number', 'invoice_number');
    }
}
