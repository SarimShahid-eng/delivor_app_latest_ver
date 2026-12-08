<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: users -> users. Mobile logins: password hash, api_token and
| device_token are copied byte-for-byte (values are never trimmed or re-encoded).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class UsersMigrator extends AbstractMigrator
{
    protected string $source = 'users';

    protected string $target = 'users';
}
