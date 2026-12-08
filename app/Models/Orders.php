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
 * Sales order booked from the mobile app (table: orders).
 * order_status: booked -> processed -> completed | cancel
 * order_by: employee (booker) | customer (self order)
 */
// GRK AFRIDI
class Orders extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'orders';

    public function order_detail(): HasMany
    {
        return $this->hasMany(OrdersDetails::class, 'order_id');
    }

    public function Customer(): BelongsTo
    {
        return $this->belongsTo(Customers::class, 'customer_id');
    }

    public function Employee(): BelongsTo
    {
        return $this->belongsTo(Employees::class, 'employee_id');
    }
}
