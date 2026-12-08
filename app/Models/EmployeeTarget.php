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

/**
 * Monthly sales target of an employee (table: employee_target).
 * employee_target.user_id stores employee.id (not users.id).
 */
// GRK AFRIDI
class EmployeeTarget extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'employee_target';

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employees::class, 'user_id');
    }
}
