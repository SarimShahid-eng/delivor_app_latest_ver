<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: password_resets -> password_resets (no id column).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class PasswordResetsMigrator extends AbstractMigrator
{
    protected string $source = 'password_resets';

    protected string $target = 'password_resets';

    protected bool $streamById = false;

    protected function orderColumns(): array
    {
        return ['email', 'created_at', 'token'];
    }
}
