<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: vendor_claim_orders -> vendor_claims.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class VendorClaimsMigrator extends AbstractMigrator
{
    protected string $source = 'vendor_claim_orders';

    protected string $target = 'vendor_claims';

    protected array $depends = ['companies'];

    protected array $money = ['total_amount' => 'total_amount'];

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('companies', $row->company_id)) {
            yield $this->reject($row, "company_id {$row->company_id} does not exist", true);

            return;
        }
        yield new Output('vendor_claims', $this->map($row));
    }
}
