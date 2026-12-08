<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: locations -> locations (unused table, kept).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class LocationsMigrator extends AbstractMigrator
{
    protected string $source = 'locations';

    protected string $target = 'locations';
}
