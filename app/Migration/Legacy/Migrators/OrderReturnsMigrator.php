<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: order_return -> order_returns (lifted_by 0/unknown -> NULL).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class OrderReturnsMigrator extends AbstractMigrator
{
    protected string $source = 'order_return';

    protected string $target = 'order_returns';

    protected array $depends = ['customers', 'employee'];

    protected array $money = ['total_amount' => 'total_amount'];

    public function changedColumns(): array
    {
        return ['lifted_by'];
    }

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('customers', $row->customer_id)) {
            yield $this->reject($row, "customer_id {$row->customer_id} does not exist", true);

            return;
        }
        $out = $this->map($row);
        if ((string) $out['lifted_by'] === '0' || ($out['lifted_by'] !== null && ! $this->ids()->has('employees', $out['lifted_by']))) {
            yield $this->note($row, "lifted_by {$out['lifted_by']} is not an employee: set to NULL", true);
            $out['lifted_by'] = null;
        }
        yield new Output('order_returns', $out);
    }
}
