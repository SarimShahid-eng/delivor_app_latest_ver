<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models;

/**
 * Announcement / policy list shown in the mobile app (table: policies).
 * Only one policy can be active at a time. No soft deletes on this table.
 */
// GRK AFRIDI
class Policy extends LegacyModel
{
    protected $table = 'policies';

    protected $casts = [
        'is_active' => 'boolean',
        'policies' => 'array',
    ];
}
