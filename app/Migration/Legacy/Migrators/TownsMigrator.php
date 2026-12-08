<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: town -> towns (rout_id -> region_id, town -> town_name).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class TownsMigrator extends AbstractMigrator
{
    protected string $source = 'town';

    protected string $target = 'towns';

    protected array $renames = ['rout_id' => 'region_id', 'town' => 'town_name'];

    protected array $depends = ['regions'];

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('regions', $row->rout_id)) {
            yield $this->reject($row, "rout_id {$row->rout_id} does not exist in regions", true);

            return;
        }
        if (! $this->claim('town', $row, $row->rout_id.'|'.$row->town)) {
            yield $this->reject($row, 'duplicate town name on the same route among live rows (unique key)', true);

            return;
        }
        yield new Output('towns', $this->map($row));
    }
}
