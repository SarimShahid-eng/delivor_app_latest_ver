<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: vendor_claim_order_details -> vendor_claim_items.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class VendorClaimItemsMigrator extends AbstractMigrator
{
    protected string $source = 'vendor_claim_order_details';

    protected string $target = 'vendor_claim_items';

    protected array $renames = ['vendor_claim_order_id' => 'vendor_claim_id', 'item_id' => 'product_id'];

    protected array $depends = ['vendor_claim_orders', 'products'];

    protected array $money = ['item_price' => 'item_price', 'qty' => 'qty', 'subtotal' => 'subtotal'];

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('vendor_claims', $row->vendor_claim_order_id)) {
            yield $this->reject($row, "vendor_claim_order_id {$row->vendor_claim_order_id} does not exist in vendor_claims", true);

            return;
        }
        if (! $this->ids()->has('products', $row->item_id)) {
            yield $this->reject($row, "item_id {$row->item_id} does not exist in products", true);

            return;
        }
        yield new Output('vendor_claim_items', $this->map($row));
    }
}
