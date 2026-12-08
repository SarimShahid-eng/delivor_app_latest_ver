<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 data conversion: failed_jobs -> failed_jobs (+ uuid column required by Laravel 13).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Support\Output;

final class FailedJobsMigrator extends AbstractMigrator
{
    protected string $source = 'failed_jobs';

    protected string $target = 'failed_jobs';

    public function transform(object $row): iterable
    {
        yield new Output($this->target, $this->map($row, ['uuid' => null]));
    }
}
