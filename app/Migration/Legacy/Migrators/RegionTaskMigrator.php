<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: regions_tasks -> region_task.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class RegionTaskMigrator extends AbstractMigrator
{
    protected string $source = 'regions_tasks';

    protected string $target = 'region_task';

    protected array $renames = ['regions_id' => 'region_id', 'tasks_id' => 'task_id'];

    protected array $depends = ['regions', 'tasks'];

    public function transform(object $row): iterable
    {
        foreach ([['tasks_id', 'tasks'], ['regions_id', 'regions']] as [$col, $table]) {
            if (! $this->ids()->has($table, $row->{$col})) {
                yield $this->reject($row, "{$col} {$row->{$col}} does not exist in {$table}");

                return;
            }
        }
        if (! $this->claim('pair', (object) ['deleted_at' => null], $row->tasks_id.'|'.$row->regions_id, false)) {
            yield $this->reject($row, 'duplicate pair (unique key)');

            return;
        }
        yield new Output('region_task', $this->map($row));
    }
}
