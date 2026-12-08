<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: employee -> employees (u_id -> user_id).
| password (legacy copy that feeds simple_password), device_token, username,
| user_role, is_active: copied byte-for-byte.
| emp_code: unique among LIVE rows (live_key) — the option chosen.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class EmployeesMigrator extends AbstractMigrator
{
    protected string $source = 'employee';

    protected string $target = 'employees';

    protected array $renames = ['u_id' => 'user_id'];

    protected array $depends = ['users'];

    public function transform(object $row): iterable
    {
        if (! $this->ids()->has('users', $row->u_id)) {
            yield $this->reject($row, "u_id {$row->u_id} does not exist in users", true);

            return;
        }
        if (! $this->claim('user', (object) ['deleted_at' => null], (string) $row->u_id, false)) {
            yield $this->reject($row, "user {$row->u_id} already belongs to another employee (unique key)", true);

            return;
        }
        if (! $this->claim('emp_code', $row, $row->emp_code)) {
            yield $this->reject($row, 'duplicate emp_code among live employees (unique key)', true);

            return;
        }
        $this->ids()->addCode('emp_code', $row->emp_code, (int) $row->id, $row->deleted_at === null);
        yield new Output('employees', $this->map($row));
    }
}
