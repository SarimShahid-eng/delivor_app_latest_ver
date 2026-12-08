<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: a legacy row (or value) that could not be
| converted. It is written to rejected_<table>.csv AND archived verbatim in
| legacy_archived_rows, so nothing is lost.
|
| $wholeRow = true : the row is NOT in the new table (e.g. orphan foreign key)
| $wholeRow = false: the row IS migrated, but one value had to change; the
|                    original row is archived for reference.
*/

namespace App\Migration\Legacy\Support;

final class Reject
{
    public function __construct(
        public readonly string $reason,
        public readonly object $row,
        public readonly bool $wholeRow = true,
        public readonly bool $blocking = false,   // needs a human decision (shown as FAIL in the report)
    ) {
    }
}
