<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: android_versions -> app_versions.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class AppVersionsMigrator extends AbstractMigrator
{
    protected string $source = 'android_versions';

    protected string $target = 'app_versions';
}
