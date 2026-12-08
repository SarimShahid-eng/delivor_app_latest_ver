<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: booked_order_details -> booked_order_items (booked_order_id / product_id resolved).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class BookedOrderItemsMigrator extends AbstractMigrator
{
    protected string $source = 'booked_order_details';

    protected string $target = 'booked_order_items';

    protected array $depends = ['booked_orders', 'products'];

    protected array $money = ['rate' => 'rate', 'qty' => 'qty', 'subtotal' => 'subtotal'];

    public function transform(object $row): iterable
    {
        yield new Output('booked_order_items', $this->map($row, [
            'booked_order_id' => $this->ids()->code('invoice_number', $row->invoice_number),
            'product_id' => $this->ids()->code('product_code', $row->product_code),
        ]));
    }
}
