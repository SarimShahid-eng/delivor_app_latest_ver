<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: order_return_details -> order_return_items.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class OrderReturnItemsMigrator extends AbstractMigrator
{
    protected string $source = 'order_return_details';

    protected string $target = 'order_return_items';

    protected array $renames = ['order_id' => 'order_return_id', 'item_id' => 'product_id'];

    protected array $depends = ['order_return', 'products'];

    protected array $money = ['item_price' => 'item_price', 'qty' => 'qty', 'subtotal' => 'subtotal'];

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('order_returns', $row->order_id)) {
            yield $this->reject($row, "order_id {$row->order_id} does not exist in order_returns", true);

            return;
        }
        if (! $this->ids()->has('products', $row->item_id)) {
            yield $this->reject($row, "item_id {$row->item_id} does not exist in products", true);

            return;
        }
        yield new Output('order_return_items', $this->map($row));
    }
}
