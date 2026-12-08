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
 * Company / vendor (table: companies).
 *
 * Companies form a two level tree: parent_id = NULL is a main company,
 * parent_id = <id> is a sub company (division) of that company.
 */
// GRK AFRIDI
class Companies extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'companies';

    /**
     * Legacy name kept for compatibility: despite the name this returns the
     * SUB companies (children) of this company.
     */
    public function parent(): HasMany
    {
        return $this->hasMany(Companies::class, 'parent_id');
    }

    /** Sub companies (same as parent()). */
    public function children(): HasMany
    {
        return $this->hasMany(Companies::class, 'parent_id');
    }

    /** The main company of a sub company. */
    public function parentCompany(): BelongsTo
    {
        return $this->belongsTo(Companies::class, 'parent_id');
    }

    /** Pivot: companies_groups (companies_id, groups_id). */
    public function Groups(): BelongsToMany
    {
        return $this->belongsToMany(Groups::class, 'companies_groups', 'companies_id', 'groups_id');
    }

    /** Products of this company (products.company_id). */
    public function products(): HasMany
    {
        return $this->hasMany(Products::class, 'company_id');
    }

    /** Products where this company is the sub company (products.sub_company_id). */
    public function subCompanyProducts(): HasMany
    {
        return $this->hasMany(Products::class, 'sub_company_id');
    }

    /** Monthly company targets inside employee tasks. */
    public function companyTasks(): HasMany
    {
        return $this->hasMany(CompanyTask::class, 'company_id');
    }

    public function companyTaskWorkflows(): HasMany
    {
        return $this->hasMany(CompanyTaskWorkflow::class, 'company_id');
    }

    /** Admin panel users with the `company` role. */
    public function admins(): HasMany
    {
        return $this->hasMany(Admin::class, 'company_id');
    }

    public function vendorClaimOrders(): HasMany
    {
        return $this->hasMany(VendorClaimOrder::class, 'company_id');
    }
}
