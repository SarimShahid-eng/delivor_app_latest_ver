<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: companies_groups -> company_group.
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;
final class CompanyGroupMigrator extends AbstractMigrator
{
    protected string $source = 'companies_groups';

    protected string $target = 'company_group';

    protected array $renames = ['groups_id' => 'group_id', 'companies_id' => 'company_id'];

    protected array $depends = ['groups', 'companies'];

    public function transform(object $row): iterable
    {
        foreach ([['groups_id', 'groups'], ['companies_id', 'companies']] as [$col, $table]) {
            if (! $this->ids()->has($table, $row->{$col})) {
                yield $this->reject($row, "{$col} {$row->{$col}} does not exist in {$table}");

                return;
            }
        }
        if (! $this->claim('pair', (object) ['deleted_at' => null], $row->groups_id.'|'.$row->companies_id, false)) {
            yield $this->reject($row, 'duplicate pair (unique key)');

            return;
        }
        yield new Output('company_group', $this->map($row));
    }
}
