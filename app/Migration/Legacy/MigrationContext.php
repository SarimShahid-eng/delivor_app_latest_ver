<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: shared state handed to every migrator.
*/

namespace App\Migration\Legacy;

use Illuminate\Database\Connection;

final class MigrationContext
{
    /** @var array<string, list<string>> table => warnings */
    public array $warnings = [];

    public function __construct(
        public readonly Connection $legacy,
        public readonly IdMap $ids,
        public readonly int $chunk,
    ) {
    }

    public function warn(string $table, string $message): void
    {
        $this->warnings[$table][] = $message;
    }
}
