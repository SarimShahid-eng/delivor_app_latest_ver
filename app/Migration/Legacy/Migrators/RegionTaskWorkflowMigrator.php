<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: regions_task_workflow -> region_task_workflow.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class RegionTaskWorkflowMigrator extends AbstractMigrator
{
    protected string $source = 'regions_task_workflow';

    protected string $target = 'region_task_workflow';

    protected array $renames = [];

    protected array $depends = ['regions', 'task_workflow'];

    public function transform(object $row): iterable
    {
        foreach ([['task_workflow_id', 'task_workflows'], ['region_id', 'regions']] as [$col, $table]) {
            if (! $this->ids()->has($table, $row->{$col})) {
                yield $this->reject($row, "{$col} {$row->{$col}} does not exist in {$table}");

                return;
            }
        }
        if (! $this->claim('pair', (object) ['deleted_at' => null], $row->task_workflow_id.'|'.$row->region_id, false)) {
            yield $this->reject($row, 'duplicate pair (unique key)');

            return;
        }
        yield new Output('region_task_workflow', $this->map($row));
    }
}
