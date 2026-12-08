<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: migrations -> migrations (framework table, copied as-is).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class MigrationsMigrator extends AbstractMigrator
{
    protected string $source = 'migrations';

    protected string $target = 'migrations';
}
