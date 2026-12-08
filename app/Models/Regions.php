<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Delivery route, shown as "Rout" in the panel (table: regions). */
// GRK AFRIDI
class Regions extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'regions';

    /** Pivot: regions_tasks (regions_id, tasks_id). */
    public function Tasks(): BelongsToMany
    {
        return $this->belongsToMany(Tasks::class, 'regions_tasks', 'regions_id', 'tasks_id');
    }

    /** Pivot: regions_task_workflow (region_id, task_workflow_id). */
    public function taskWorkflows(): BelongsToMany
    {
        return $this->belongsToMany(TaskWorkflow::class, 'regions_task_workflow', 'region_id', 'task_workflow_id');
    }

    /** Towns on this route (town.rout_id). */
    public function towns(): HasMany
    {
        return $this->hasMany(Town::class, 'rout_id');
    }

    public function customers(): HasMany
    {
        return $this->hasMany(Customers::class, 'region_id');
    }
}
