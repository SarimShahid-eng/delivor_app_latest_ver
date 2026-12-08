<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stock batch imported from CSV (table: stocks, no timestamps).
 * stocks.product_id stores products.product_code (not products.id).
 */
// GRK AFRIDI
class Stock extends LegacyModel
{
    protected $table = 'stocks';

    public $timestamps = false;

    /**
     * Legacy relation kept unchanged (matches stocks.product_id against
     * products.id). Screens that need the real product use product().
     */
    public function parentProduct(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id');
    }

    /** Correct product link: stocks.product_id = products.product_code. */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Products::class, 'product_id', 'product_code');
    }
}
