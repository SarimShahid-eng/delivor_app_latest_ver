<?php

/*
|--------------------------------------------------------------------------
| Pharmex Distribution System (Delivor) — Laravel 13 upgrade
| Developed & maintained by: GRK AFRIDI
|--------------------------------------------------------------------------
*/

namespace App\Models\Concerns;

use DateTimeInterface;

/**
 * Laravel 7+ serialises dates as ISO-8601 (2024-01-01T10:00:00.000000Z).
 * The legacy Laravel 6 application (and the Android app that consumes its
 * JSON) used "Y-m-d H:i:s", so that format is kept for every model.
 */
trait LegacyDateSerialization
{
    protected function serializeDate(DateTimeInterface $date): string
    {
        return $date->format('Y-m-d H:i:s');
    }
}
