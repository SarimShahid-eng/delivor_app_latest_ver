<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: api_log -> api_logs (method -> endpoint, responce -> response).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class ApiLogsMigrator extends AbstractMigrator
{
    protected string $source = 'api_log';

    protected string $target = 'api_logs';

    protected array $renames = ['method' => 'endpoint', 'responce' => 'response'];
}
