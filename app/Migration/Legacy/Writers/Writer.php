<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: common interface of the SQL-file writer,
| the direct database writer and the dry-run writer. The runner talks only to
| this interface, so every mode converts the data in exactly the same way.
*/

namespace App\Migration\Legacy\Writers;

interface Writer
{
    public function begin(array $meta): void;

    /** @param list<array<string, mixed>> $rows rows of one table, same keys in the same order */
    public function insert(string $table, array $rows): void;

    /** Data is complete — commit. */
    public function commit(): void;

    /** Statements that must run after the data (AUTO_INCREMENT resets). */
    public function after(array $statements): void;

    public function finish(array $meta): void;

    public function name(): string;
}
