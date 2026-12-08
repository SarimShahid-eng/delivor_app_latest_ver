<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: sites -> sites.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class SitesMigrator extends AbstractMigrator
{
    protected string $source = 'sites';

    protected string $target = 'sites';
}
