<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Mobile app login (table: users). user_role: employee | customer.
 * Not used for the admin panel (that is App\Models\Admin).
 */
// GRK AFRIDI
class Users extends LegacyModel
{
    use SoftDeletes;

    protected $table = 'users';

    public function customer(): HasOne
    {
        return $this->hasOne(Customers::class, 'u_id');
    }

    public function employee(): HasOne
    {
        return $this->hasOne(Employees::class, 'u_id');
    }
}
