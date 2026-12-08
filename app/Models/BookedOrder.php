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

/**
 * Completed/booked invoice imported from the distribution software TXT file
 * (table: booked_orders).
 *
 * Note: booked_orders.employee_id stores the employee CODE (employee.emp_code),
 * and customer_code stores customers.customer_code — these are logical links,
 * there are no foreign keys in the database.
 *
 * The table has a deleted_at column but the legacy model never used soft
 * deletes, so they are intentionally not enabled (same query results).
 */
// GRK AFRIDI
class BookedOrder extends LegacyModel
{
    protected $table = 'booked_orders';

    /** Invoice lines (booked_order_details.invoice_number = booked_orders.invoice_number). */
    public function booked_order(): HasMany
    {
        return $this->hasMany(BookedOrderDetail::class, 'invoice_number', 'invoice_number');
    }

    /** Alias of booked_order() with a clearer name. */
    public function details(): HasMany
    {
        return $this->booked_order();
    }

    public function employees(): BelongsTo
    {
        return $this->belongsTo(Employees::class, 'employee_id', 'emp_code');
    }

    public function customers(): BelongsTo
    {
        return $this->belongsTo(Customers::class, 'customer_code', 'customer_code');
    }
}
