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

/** Per-company target inside an employee's monthly task (table: company_task). */
// GRK AFRIDI
class CompanyTask extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'company_task';

    public function Company(): BelongsTo
    {
        return $this->belongsTo(Companies::class, 'company_id');
    }

    public function task(): BelongsTo
    {
        return $this->belongsTo(Tasks::class, 'task_id');
    }
}
