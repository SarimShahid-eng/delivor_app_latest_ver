<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: groups -> groups (+ created_by/updated_by, empty).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class GroupsMigrator extends AbstractMigrator
{
    protected string $source = 'groups';

    protected string $target = 'groups';

    public function transform(object $row): iterable
    {
        yield new Output($this->target, $this->map($row, ['created_by' => null, 'updated_by' => null]));
    }
}
