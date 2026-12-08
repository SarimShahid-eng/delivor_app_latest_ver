<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: order_details -> order_items (item_id -> product_id).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class OrderItemsMigrator extends AbstractMigrator
{
    protected string $source = 'order_details';

    protected string $target = 'order_items';

    protected array $renames = ['item_id' => 'product_id'];

    protected array $depends = ['orders', 'products'];

    protected array $money = ['item_price' => 'item_price', 'qty' => 'qty', 'subtotal' => 'subtotal'];

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('orders', $row->order_id)) {
            yield $this->reject($row, "order_id {$row->order_id} does not exist in orders", true);

            return;
        }
        if (! $this->ids()->has('products', $row->item_id)) {
            yield $this->reject($row, "item_id {$row->item_id} does not exist in products", true);

            return;
        }
        yield new Output('order_items', $this->map($row));
    }
}
