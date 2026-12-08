<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: admins -> admins + admin_permissions.
| added_by_id -> created_by. The JSON `rights` object becomes one
| admin_permissions row per key with value 1; the adapter rebuilds the same
| object (all 35 keys, 0/1, same order). Admins without a rights object
| (role admin/company) keep returning NULL.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
use App\Migration\Legacy\Support\PermissionCatalog;

final class AdminsMigrator extends AbstractMigrator
{
    protected string $source = 'admins';

    protected string $target = 'admins';

    protected array $renames = ['added_by_id' => 'created_by'];

    protected array $drop = ['rights'];

    protected array $depends = ['companies'];

    public function changedColumns(): array
    {
        return ['created_by', 'company_id'];
    }

    public function transform(object $row): iterable
    {
        $out = $this->map($row);

        if ((string) $out['created_by'] === '0') {
            $out['created_by'] = null;
        } elseif ($out['created_by'] !== null && ! $this->ids()->has('admins', $out['created_by']) && (string) $out['created_by'] !== (string) $row->id) {
            // rows arrive in id order; a forward reference is checked again by the verifier (FK)
            yield $this->note($row, "added_by_id {$out['created_by']} is not an earlier admin: set to NULL");
            $out['created_by'] = null;
        }
        if (! $this->isZero($out['company_id']) && ! $this->ids()->has('companies', $out['company_id'])) {
            yield $this->note($row, "company_id {$out['company_id']} does not exist: set to NULL", true);
            $out['company_id'] = null;
        }
        if (! $this->claim('email', $row, $row->email)) {
            yield $this->reject($row, 'duplicate e-mail among live admins (unique key)', true);

            return;
        }
        yield new Output('admins', $out);

        if ($row->rights === null) {
            return;
        }
        $rights = json_decode($row->rights, true);
        if (! is_array($rights)) {
            yield $this->note($row, 'rights is not a JSON object: no permissions converted', true);

            return;
        }
        $rebuilt = [];
        foreach (PermissionCatalog::KEYS as $key) {
            $rebuilt[$key] = (int) ! empty($rights[$key]);
        }
        if (json_encode($rebuilt) !== json_encode($rights)) {
            yield $this->note($row, 'rights has keys or values outside the 35-key catalogue: the rebuilt object differs', true);
        }
        foreach (PermissionCatalog::KEYS as $key) {
            if (! empty($rights[$key])) {
                yield new Output('admin_permissions', ['admin_id' => $row->id, 'permission_id' => PermissionCatalog::idFor($key), 'created_at' => $row->updated_at], false);
            }
        }
    }
}
