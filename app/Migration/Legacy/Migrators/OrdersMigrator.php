<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: orders -> orders (status -> visit_status).
| employee_id 0 (customer self-order) -> NULL; the adapter returns "0".
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class OrdersMigrator extends AbstractMigrator
{
    protected string $source = 'orders';

    protected string $target = 'orders';

    protected array $renames = ['status' => 'visit_status'];

    protected array $depends = ['customers', 'employee'];

    protected array $money = ['total_amount' => 'total_amount'];

    public function changedColumns(): array
    {
        return ['employee_id'];
    }

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('customers', $row->customer_id)) {
            yield $this->reject($row, "customer_id {$row->customer_id} does not exist", true);

            return;
        }
        $out = $this->map($row);
        if ($this->isZero($out['employee_id'])) {
            $out['employee_id'] = null;   // self-order; API keeps returning "0"
        } elseif (! $this->ids()->has('employees', $out['employee_id'])) {
            yield $this->note($row, "employee_id {$out['employee_id']} does not exist: set to NULL (API would return \"0\")", true);
            $out['employee_id'] = null;
        }
        yield new Output('orders', $out);
    }
}
