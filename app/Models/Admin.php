<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use App\Models\Concerns\LegacyDateSerialization;
use App\Traits\DianujHashidsTrait;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Admin panel user (table: admins).
 *
 * user_role: admin | user | company
 *  - admin   : full access
 *  - user    : access controlled by the JSON `rights` column
 *  - company : company portal (company_id -> companies.id)
 */
// GRK AFRIDI
class Admin extends Authenticatable
{
    use DianujHashidsTrait, LegacyDateSerialization, Notifiable, SoftDeletes;

    protected $table = 'admins';

    protected $primaryKey = 'id';

    protected $guard = 'admin';

    protected $fillable = [
        'email', 'password', 'firstname', 'lastname', 'image', 'user_role',
    ];

    protected $hidden = [
        'password', 'remember_token',
    ];

    protected $casts = [
        'rights' => 'object',
    ];

    public function getFullNameAttribute()
    {
        return ucwords($this->firstname.' '.$this->lastname);
    }

    /** Admin who created this account (admins.added_by_id -> admins.id). */
    public function added_by(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'added_by_id');
    }

    /** Accounts created by this admin. */
    public function addedUsers(): HasMany
    {
        return $this->hasMany(Admin::class, 'added_by_id');
    }

    /** Company linked to a `company` role user (admins.company_id -> companies.id). */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Companies::class, 'company_id');
    }

    public function scopeAgents($query)
    {
        return $query->where('user_role', 'agent');
    }

    public function getIsAdminAttribute()
    {
        return $this->user_role == 'admin';
    }

    public function getIsManagerAttribute()
    {
        return $this->user_role == 'manager';
    }

    public function getIsBookerAttribute()
    {
        return $this->user_role == 'booker';
    }

    public function getIsAgentAttribute()
    {
        return $this->user_role == 'agent';
    }
}
