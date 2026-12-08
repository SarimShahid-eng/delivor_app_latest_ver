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

/**
 * Product (table: products).
 * company_id -> companies.id (main company), sub_company_id -> companies.id (division).
 * product_code is the business key used by stocks and booked orders.
 */
// GRK AFRIDI
class Products extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'products';

    protected $casts = [
        'is_bonus' => 'boolean',
    ];

    public function Companies(): BelongsTo
    {
        return $this->belongsTo(Companies::class, 'company_id');
    }

    /** Sub company (division). */
    public function company_group(): BelongsTo
    {
        return $this->belongsTo(Companies::class, 'sub_company_id');
    }

    /** Monthly company targets for the product's company (company_task.company_id). */
    public function company_target(): HasMany
    {
        return $this->hasMany(CompanyTask::class, 'company_id', 'company_id');
    }

    /** Stock batches (stocks.product_id holds the product CODE). */
    public function stocks(): HasMany
    {
        return $this->hasMany(Stock::class, 'product_id', 'product_code');
    }

    public function orderDetails(): HasMany
    {
        return $this->hasMany(OrdersDetails::class, 'item_id');
    }

    public function returnDetails(): HasMany
    {
        return $this->hasMany(OrderReturnDetails::class, 'item_id');
    }

    public function bookedOrderDetails(): HasMany
    {
        return $this->hasMany(BookedOrderDetail::class, 'product_code', 'product_code');
    }
}
