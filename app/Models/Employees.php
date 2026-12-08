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
 * Order booker / field employee (table: employee).
 *
 * Login for the mobile app lives in `users` (employee.u_id -> users.id).
 * emp_code is unique and is what the distribution software uses
 * (booked_orders.employee_id = employee.emp_code).
 */
// GRK AFRIDI
class Employees extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'employee';

    protected $appends = ['simple_password'];

    public function getSimplePasswordAttribute()
    {
        $pass = base64_decode((string) $this->password);
        $pass1 = base64_decode($pass);

        return $pass1;
    }

    /** Mobile app login account. */
    public function UserDetails(): BelongsTo
    {
        return $this->belongsTo(Users::class, 'u_id');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Orders::class, 'employee_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Tasks::class, 'employee_id');
    }

    public function taskWorkflows(): HasMany
    {
        return $this->hasMany(TaskWorkflow::class, 'employee_id');
    }

    public function targets(): HasMany
    {
        return $this->hasMany(EmployeeTarget::class, 'user_id');
    }

    /** Invoices imported from the distribution software (by emp_code). */
    public function bookedOrders(): HasMany
    {
        return $this->hasMany(BookedOrder::class, 'employee_id', 'emp_code');
    }

    /** Expiry returns this employee marked as lifted (order_return.lifted_by). */
    public function liftedReturns(): HasMany
    {
        return $this->hasMany(OrderReturn::class, 'lifted_by');
    }
}
