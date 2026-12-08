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
use Illuminate\Database\Eloquent\Model;

/**
 * Base model for every table of the existing database.
 *
 * The schema is the source of truth: each child model declares its real
 * table, key and timestamp configuration explicitly instead of relying on
 * Laravel naming conventions.
 */
// GRK AFRIDI
abstract class LegacyModel extends Model
{
    use DianujHashidsTrait, LegacyDateSerialization;

    /** The legacy models were fully unguarded. */
    protected $guarded = [];
}
