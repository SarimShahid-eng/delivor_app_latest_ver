<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: a converted row destined for a new table.
*/

namespace App\Migration\Legacy\Support;

final class Output
{
    /** @param array<string, string|int|float|null> $row column => value, in new-table column order */
    public function __construct(
        public readonly string $table,
        public readonly array $row,
        public readonly bool $counts = true,   // false for helper rows that are not 1:1 with a source row
    ) {
    }
}
