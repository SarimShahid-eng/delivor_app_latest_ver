<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: products -> products.
| company_id / sub_company_id pointing to missing companies are KEPT
| (placeholder companies are created by CompaniesMigrator).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class ProductsMigrator extends AbstractMigrator
{
    protected string $source = 'products';

    protected string $target = 'products';

    protected array $depends = ['companies'];

    protected array $money = ['unit_price' => 'unit_price', 'retail_price' => 'retail_price', 'gst' => 'gst', 'gst_amt' => 'gst_amt'];

    public function changedColumns(): array
    {
        return ['sub_company_id'];
    }

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('companies', $row->company_id)) {
            yield $this->reject($row, "company_id {$row->company_id} does not exist", true);

            return;
        }
        $out = $this->map($row);
        if ((string) $out['sub_company_id'] === '0') {
            yield $this->note($row, 'sub_company_id 0 stored as NULL');
            $out['sub_company_id'] = null;
        } elseif ($out['sub_company_id'] !== null && ! $this->ids()->has('companies', $out['sub_company_id'])) {
            yield $this->note($row, "sub_company_id {$out['sub_company_id']} does not exist: set to NULL", true);
            $out['sub_company_id'] = null;
        }
        if (! $this->claim('code', $row, $row->product_code)) {
            yield $this->reject($row, 'duplicate product_code among live products (unique key)', true);

            return;
        }
        $this->ids()->addCode('product_code', $row->product_code, (int) $row->id, $row->deleted_at === null);
        yield new Output('products', $out);
    }
}
