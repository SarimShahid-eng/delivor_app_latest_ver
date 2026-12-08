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

/** Per-company target inside a task workflow template (table: company_task_workflow). */
// GRK AFRIDI
class CompanyTaskWorkflow extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'company_task_workflow';

    public function Company(): BelongsTo
    {
        return $this->belongsTo(Companies::class, 'company_id');
    }

    public function taskWorkflow(): BelongsTo
    {
        return $this->belongsTo(TaskWorkflow::class, 'task_workflow_id');
    }
}
