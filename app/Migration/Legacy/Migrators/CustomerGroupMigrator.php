<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: customers_groups -> customer_group.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class CustomerGroupMigrator extends AbstractMigrator
{
    protected string $source = 'customers_groups';

    protected string $target = 'customer_group';

    protected array $renames = ['groups_id' => 'group_id', 'customers_id' => 'customer_id'];

    protected array $depends = ['groups', 'customers'];

    public function transform(object $row): iterable
    {
        foreach ([['groups_id', 'groups'], ['customers_id', 'customers']] as [$col, $table]) {
            if (! $this->ids()->has($table, $row->{$col})) {
                yield $this->reject($row, "{$col} {$row->{$col}} does not exist in {$table}");

                return;
            }
        }
        if (! $this->claim('pair', (object) ['deleted_at' => null], $row->groups_id.'|'.$row->customers_id, false)) {
            yield $this->reject($row, 'duplicate pair (unique key)');

            return;
        }
        yield new Output('customer_group', $this->map($row));
    }
}
