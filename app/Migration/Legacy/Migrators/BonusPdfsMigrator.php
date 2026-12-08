<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: bonus_pdfs -> bonus_pdfs (the old table had no primary key).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class BonusPdfsMigrator extends AbstractMigrator
{
    protected string $source = 'bonus_pdfs';

    protected string $target = 'bonus_pdfs';

    protected bool $streamById = false;

    private array $seen = [];

    protected function orderColumns(): array
    {
        return ['id', 'created_at', 'file_name'];
    }

    public function transform(object $row): iterable
    {
        if ($row->id === null || isset($this->seen[(string) $row->id])) {
            yield $this->reject($row, 'id is NULL or duplicated (the new table has a primary key)', true);

            return;
        }
        $this->seen[(string) $row->id] = true;
        yield new Output('bonus_pdfs', $this->map($row));
    }
}
