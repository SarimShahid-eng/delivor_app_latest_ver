<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: employee_target -> employee_targets (user_id -> employee_id, month -> period).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class EmployeeTargetsMigrator extends AbstractMigrator
{
    protected string $source = 'employee_target';

    protected string $target = 'employee_targets';

    protected array $renames = ['user_id' => 'employee_id', 'month' => 'period'];

    protected array $drop = ['month_name'];

    protected array $depends = ['employee'];

    protected array $money = ['target' => 'target', 'achieve_target' => 'achieve_target'];

    public function changedColumns(): array
    {
        return ['period'];
    }

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('employees', $row->user_id)) {
            yield $this->reject($row, "user_id {$row->user_id} does not exist in employee", true);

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
        yield new Output('employee_targets', $this->map($row, ['period' => $period]));
    }
}
