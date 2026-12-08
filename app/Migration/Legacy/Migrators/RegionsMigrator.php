<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: regions -> regions (region_name unique among live rows).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class RegionsMigrator extends AbstractMigrator
{
    protected string $source = 'regions';

    protected string $target = 'regions';

    public function transform(object $row): iterable
    {
        if (! $this->claim('name', $row, $row->region_name)) {
            yield $this->reject($row, 'duplicate region_name among live routes (unique key)', true);

            return;
        }
        yield new Output('regions', $this->map($row));
    }
}
