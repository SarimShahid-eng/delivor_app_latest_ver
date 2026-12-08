<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: companies -> companies.
| Company IDs referenced elsewhere but missing here (products -> 356, 358;
| sub companies 231, 354, 355, 357, 359) are created as SOFT-DELETED
| placeholder companies (status 0, is_placeholder 1): no product is lost and
| the app sees what it sees today (no live company behind those IDs).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class CompaniesMigrator extends AbstractMigrator
{
    protected string $source = 'companies';

    protected string $target = 'companies';

    public function changedColumns(): array
    {
        return ['parent_id'];
    }

    public function transform(object $row): iterable
    {
        $out = $this->map($row);
        if ((string) $out['parent_id'] === '0') {
            yield $this->note($row, 'parent_id 0 stored as NULL (main company)');
            $out['parent_id'] = null;
        }
        yield new Output('companies', $out);
    }

    public function after(): iterable
    {
        $refs = [];
        $collect = function (string $table, string $col) use (&$refs) {
            $rows = $this->ctx->legacy->table($table)
                ->selectRaw("`{$col}` AS ref, MIN(`created_at`) AS first_seen, COUNT(*) AS n")
                ->whereNotNull($col)->where($col, '<>', 0)->groupBy($col)->orderBy($col)->get();
            foreach ($rows as $r) {
                $k = (string) $r->ref;
                if ($this->ids()->has('companies', $k)) {
                    continue;
                }
                $refs[$k]['by'][] = "{$table}.{$col} ({$r->n} rows)";
                $refs[$k]['first_seen'] = min(array_filter([$refs[$k]['first_seen'] ?? null, $r->first_seen])) ?: null;
            }
        };
        $collect('products', 'company_id');
        $collect('products', 'sub_company_id');
        $collect('admins', 'company_id');
        $collect('vendor_claim_orders', 'company_id');
        $collect('companies', 'parent_id');
        ksort($refs, SORT_NUMERIC);

        foreach ($refs as $id => $info) {
            // deterministic values: a re-run produces the identical row
            $ts = $info['first_seen'];
            $this->ctx->warn($this->source, "placeholder company {$id} created (soft-deleted, is_placeholder=1) — referenced by ".implode(', ', $info['by']));
            yield new Output('companies', [
                'id' => (string) $id, 'company_name' => "[missing company #{$id}]", 'parent_id' => null, 'status' => '0',
                'deleted_at' => $ts, 'created_at' => $ts, 'updated_at' => $ts, 'is_placeholder' => 1,
            ]);
        }
    }
}
