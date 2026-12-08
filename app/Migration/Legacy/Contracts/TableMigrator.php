<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: data conversion tool (legacy DB -> new DB).
*/

namespace App\Migration\Legacy\Contracts;

use App\Migration\Legacy\MigrationContext;

/**
 * One migrator per legacy table: Extract (source) -> Transform -> Load (by the
 * runner, through a Writer).
 */
interface TableMigrator
{
    /** Legacy table name, e.g. "order_details". */
    public function sourceTable(): string;

    /** Main table written in the new database, e.g. "order_items". */
    public function targetTable(): string;

    /** Legacy tables that must be converted first (foreign-key parents). */
    public function dependsOn(): array;

    /** Streams the legacy rows (generator, chunked — never loads a whole table). */
    public function source(): iterable;

    /**
     * Converts one legacy row. Yields Support\Output (a row for a new table)
     * and/or Support\Reject (row that cannot be converted, with the reason).
     */
    public function transform(object $row): iterable;

    /** Rows generated after the whole source was read (e.g. placeholders). */
    public function after(): iterable;

    /** Numeric columns to reconcile: [legacy column => new column]. */
    public function moneyColumns(): array;

    public function setContext(MigrationContext $context): void;
}
