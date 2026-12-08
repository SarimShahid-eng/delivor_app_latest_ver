<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

/**
 * Request log written by the mobile API (table: api_log).
 * The table only has created_at (database default), no updated_at.
 */
// GRK AFRIDI
class ApiLog extends LegacyModel
{
    protected $table = 'api_log';

    const UPDATED_AT = null;
}
