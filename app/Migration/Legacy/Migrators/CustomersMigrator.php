<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: customers -> customers (u_id -> user_id).
| username / user_role / is_active are kept exactly (the mobile API returns
| them). App login keeps using users.is_active (Rule 2).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class CustomersMigrator extends AbstractMigrator
{
    protected string $source = 'customers';

    protected string $target = 'customers';

    protected array $renames = ['u_id' => 'user_id'];

    protected array $depends = ['users', 'regions', 'town'];

    protected array $money = ['value' => 'value'];

    public function transform(object $row): iterable
    {
        foreach ([['u_id', 'users'], ['region_id', 'regions'], ['town_id', 'towns']] as [$col, $table]) {
            if (! $this->ids()->has($table, $row->{$col})) {
                yield $this->reject($row, "{$col} {$row->{$col}} does not exist in {$table}", true);

                return;
            }
        }
        if (! $this->claim('user', (object) ['deleted_at' => null], (string) $row->u_id, false)) {
            yield $this->reject($row, "user {$row->u_id} already belongs to another customer (unique key)", true);

            return;
        }
        if (! $this->claim('code', $row, $row->customer_code)) {
            yield $this->reject($row, 'duplicate customer_code among live customers (unique key)', true);

            return;
        }
        $this->ids()->addCode('customer_code', $row->customer_code, (int) $row->id, $row->deleted_at === null);
        yield new Output('customers', $this->map($row));
    }
}
