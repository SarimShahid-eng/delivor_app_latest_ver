<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: booked_orders -> booked_orders (employee_id -> employee_code;
| customer_id / employee_id resolved from the codes, NULL when unknown).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class BookedOrdersMigrator extends AbstractMigrator
{
    protected string $source = 'booked_orders';

    protected string $target = 'booked_orders';

    protected array $renames = ['employee_id' => 'employee_code'];

    protected array $depends = ['customers', 'employee'];

    protected array $money = ['total_amount' => 'total_amount'];

    public function transform(object $row): iterable
    {
        if (! in_array($row->status, ['S', 'R', ''], true)) {
            yield $this->reject($row, "status '{$row->status}' is not S, R or empty", true);

            return;
        }
        $this->ids()->addCode('invoice_number', $row->invoice_number, (int) $row->id, $row->deleted_at === null);
        yield new Output('booked_orders', $this->map($row, [
            'customer_id' => $this->ids()->code('customer_code', $row->customer_code),
            'employee_id' => $this->ids()->code('emp_code', $row->employee_id),
        ]));
    }
}
