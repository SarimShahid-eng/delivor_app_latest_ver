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
 * Expiry return request (table: order_return).
 * status flow: pending -> approved | rejected -> lifted -> vendor_claim
 */
// GRK AFRIDI
class OrderReturn extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'order_return';

    public function Customer(): BelongsTo
    {
        return $this->belongsTo(Customers::class, 'customer_id');
    }

    public function order_detail(): HasMany
    {
        return $this->hasMany(OrderReturnDetails::class, 'order_id');
    }

    /** Employee who lifted the stock (order_return.lifted_by -> employee.id). */
    public function liftedBy(): BelongsTo
    {
        return $this->belongsTo(Employees::class, 'lifted_by');
    }
}
