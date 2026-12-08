<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: --dry-run writer. Converts everything,
| writes nothing (only the report and rejected_*.csv files).
*/

namespace App\Migration\Legacy\Writers;

final class NullWriter implements Writer
{
    public function begin(array $meta): void {}

    public function insert(string $table, array $rows): void {}

    public function commit(): void {}

    public function after(array $statements): void {}

    public function finish(array $meta): void {}

    public function name(): string
    {
        return 'dry-run';
    }
}
