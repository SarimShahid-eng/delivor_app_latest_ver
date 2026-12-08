<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: company_task_workflow -> task_workflow_targets.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class TaskWorkflowTargetsMigrator extends AbstractMigrator
{
    protected string $source = 'company_task_workflow';

    protected string $target = 'task_workflow_targets';

    protected array $drop = ['month'];

    protected array $depends = ['task_workflow', 'companies'];

    protected array $money = ['target_amt' => 'target_amt', 'achieve_target' => 'achieve_target'];

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('task_workflows', $row->task_workflow_id)) {
            yield $this->reject($row, "task_workflow_id {$row->task_workflow_id} does not exist in task_workflow");

            return;
        }
        if (! $this->ids()->has('companies', $row->company_id)) {
            yield $this->reject($row, "company_id {$row->company_id} does not exist", true);

            return;
        }
        // month is not stored any more: it is always the parent's month
        $period = $this->ids()->meta('task_workflows', $row->task_workflow_id);
        if ($period !== null && $row->month !== null && $this->periodTexts($period)[0] !== $row->month) {
            yield $this->note($row, "month '{$row->month}' differs from the parent month: the parent month will be returned", true);
        }
        yield new Output('task_workflow_targets', $this->map($row));
    }
}
