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

/** Group of companies/vendors (table: groups). */
// GRK AFRIDI
class Groups extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'groups';

    /** Pivot: companies_groups (groups_id, companies_id). */
    public function Companies(): BelongsToMany
    {
        return $this->belongsToMany(Companies::class, 'companies_groups', 'groups_id', 'companies_id');
    }

    /** Pivot: customers_groups (groups_id, customers_id). */
    public function Customers(): BelongsToMany
    {
        return $this->belongsToMany(Customers::class, 'customers_groups', 'groups_id', 'customers_id');
    }

    public function tasks(): HasMany
    {
        return $this->hasMany(Tasks::class, 'groups_id');
    }
}
