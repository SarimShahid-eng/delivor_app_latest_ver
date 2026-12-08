<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: tasks -> tasks.
| month 'm-Y' + month_name 'F Y' -> period DATE (first day of the month);
| the adapter rebuilds both texts. groups_id -> group_id, 0 -> NULL (the
| API still returns "0").
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class TasksMigrator extends AbstractMigrator
{
    protected string $source = 'tasks';

    protected string $target = 'tasks';

    protected array $renames = ['month' => 'period', 'groups_id' => 'group_id'];

    protected array $drop = ['month_name'];

    protected array $depends = ['employee', 'groups'];

    protected array $money = ['target' => 'target', 'achieve_target' => 'achieve_target'];

    public function changedColumns(): array
    {
        return ['period', 'group_id'];
    }

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('employees', $row->employee_id)) {
            yield $this->reject($row, "employee_id {$row->employee_id} does not exist in employee", true);

            return;
        }
        $period = $this->monthToPeriod($row->month);
        if ($period === null) {
            yield $this->reject($row, "month '{$row->month}' is not a valid m-Y month", true);

            return;
        }
        [$m, $name] = $this->periodTexts($period);
        if ($m !== $row->month || $name !== $row->month_name) {
            yield $this->note($row, "month/month_name '{$row->month}'/'{$row->month_name}' will be returned as '{$m}'/'{$name}'", true);
        }
        $out = $this->map($row);
        $out['period'] = $period;
        if ($this->isZero($out['group_id'])) {
            $out['group_id'] = null;
        } elseif (! $this->ids()->has('groups', $out['group_id'])) {
            yield $this->note($row, "groups_id {$out['group_id']} does not exist: set to NULL (API would return \"0\")", true);
            $out['group_id'] = null;
        }
        if (! $this->claim('employee_period', $row, $row->employee_id.'|'.$period, false)) {
            yield $this->reject($row, 'second live task for the same employee and month (unique key)', true);

            return;
        }
        $this->ids()->add('tasks', $row->id, $period);
        yield new Output('tasks', $out);
    }
}
