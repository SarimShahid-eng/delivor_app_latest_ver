<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: booked_order_table_logs -> booked_order_imports.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class BookedOrderImportsMigrator extends AbstractMigrator
{
    protected string $source = 'booked_order_table_logs';

    protected string $target = 'booked_order_imports';
}
