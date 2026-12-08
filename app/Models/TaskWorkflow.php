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

/** Reusable task template (table: task_workflow). */
// GRK AFRIDI
class TaskWorkflow extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'task_workflow';

    /** Pivot: regions_task_workflow (task_workflow_id, region_id) — has real FKs. */
    public function Regions(): BelongsToMany
    {
        return $this->belongsToMany(Regions::class, 'regions_task_workflow', 'task_workflow_id', 'region_id');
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
        return $this->hasMany(CompanyTaskWorkflow::class, 'task_workflow_id');
    }
}
