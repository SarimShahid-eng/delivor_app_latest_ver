<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: stocks -> stocks (product_id -> product_code; product_id resolved from the code).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class StocksMigrator extends AbstractMigrator
{
    protected string $source = 'stocks';

    protected string $target = 'stocks';

    protected array $renames = ['product_id' => 'product_code'];

    protected array $depends = ['products'];

    protected array $money = ['qty' => 'qty', 'rate' => 'rate'];

    public function transform(object $row): iterable
    {
        yield new Output('stocks', $this->map($row, ['product_id' => $this->ids()->code('product_code', $row->product_id)]));
    }
}
