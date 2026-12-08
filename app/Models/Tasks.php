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
 * Monthly task of an employee (table: tasks): one row per employee per month
 * ("m-Y"), with the routes to cover and per-company targets (company_task).
 */
// GRK AFRIDI
class Tasks extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'tasks';

    /** Pivot: regions_tasks (tasks_id, regions_id). */
    public function Regions(): BelongsToMany
    {
        return $this->belongsToMany(Regions::class, 'regions_tasks', 'tasks_id', 'regions_id');
    }

    public function Groups(): BelongsTo
    {
        return $this->belongsTo(Groups::class, 'groups_id');
    }

    public function Employees(): BelongsTo
    {
        return $this->belongsTo(Employees::class, 'employee_id');
    }

    public function company_task(): HasMany
    {
        return $this->hasMany(CompanyTask::class, 'task_id');
    }
}
