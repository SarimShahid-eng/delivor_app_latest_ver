<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: base class of every table migrator.
|
| Default behaviour = copy the row unchanged, applying the column renames of
| docs/mapping.md. The new tables keep the legacy column order, so the output
| row keeps the legacy key order (new columns are appended by subclasses).
*/

namespace App\Migration\Legacy\Migrators;

use App\Migration\Legacy\Contracts\TableMigrator;
use App\Migration\Legacy\IdMap;
use App\Migration\Legacy\MigrationContext;
use App\Migration\Legacy\Support\Output;
use App\Migration\Legacy\Support\Reject;

abstract class AbstractMigrator implements TableMigrator
{
    protected string $source;

    protected string $target;

    /** @var array<string, string> legacy column => new column */
    protected array $renames = [];

    /** @var list<string> legacy columns that are not copied (derived / moved) */
    protected array $drop = [];

    protected array $depends = [];

    /** @var array<string, string> */
    protected array $money = [];

    /** false for tables without a reliable unique id (offset-based streaming) */
    protected bool $streamById = true;

    protected MigrationContext $ctx;

    public function sourceTable(): string
    {
        return $this->source;
    }

    public function targetTable(): string
    {
        return $this->target;
    }

    public function dependsOn(): array
    {
        return $this->depends;
    }

    public function moneyColumns(): array
    {
        return $this->money;
    }

    /**
     * legacy column => new column, for the columns copied unchanged (used by
     * the Verifier to compare every value of every row).
     */
    public function columnMap(): array
    {
        $cols = [];
        foreach (\App\Migration\Legacy\Support\TargetSchema::columns($this->target) as $c) {
            $cols[$c] = true;
        }
        $map = [];
        foreach ($this->legacyColumns() as $col) {
            if (in_array($col, $this->drop, true)) {
                continue;
            }
            $new = $this->renames[$col] ?? $col;
            if (isset($cols[$new])) {
                $map[$col] = $new;
            }
        }

        return $map;
    }

    /** New columns a migrator may change on purpose (0 -> NULL, month -> period ...). */
    public function changedColumns(): array
    {
        return [];
    }

    public function legacyColumns(): array
    {
        return $this->ctx->legacy->getSchemaBuilder()->getColumnListing($this->source);
    }

    public function keepsIds(): bool
    {
        return $this->streamById || $this->source === 'bonus_pdfs';
    }

    public function setContext(MigrationContext $context): void
    {
        $this->ctx = $context;
    }

    protected function ids(): IdMap
    {
        return $this->ctx->ids;
    }

    /** Streams the legacy table in chunks (lazyById = keyset pagination, flat memory). */
    public function source(): iterable
    {
        $q = $this->ctx->legacy->table($this->source);

        if ($this->streamById) {
            return $q->lazyById($this->ctx->chunk, 'id');
        }

        return $q->orderBy($this->orderColumns()[0])->when(count($this->orderColumns()) > 1, function ($q) {
            foreach (array_slice($this->orderColumns(), 1) as $c) {
                $q->orderBy($c);
            }
        })->lazy($this->ctx->chunk);
    }

    protected function orderColumns(): array
    {
        return ['id'];
    }

    public function transform(object $row): iterable
    {
        yield new Output($this->target, $this->map($row));
    }

    public function after(): iterable
    {
        return [];
    }

    /** Copies a legacy row, renaming / dropping columns, keeping the column order. */
    protected function map(object $row, array $extra = []): array
    {
        $out = [];
        foreach ((array) $row as $col => $value) {
            if (in_array($col, $this->drop, true)) {
                continue;
            }
            $out[$this->renames[$col] ?? $col] = $value;
        }

        return $extra ? array_merge($out, $extra) : $out;
    }

    protected function reject(object $row, string $reason, bool $blocking = false): Reject
    {
        return new Reject($reason, $row, true, $blocking);
    }

    /** The row is migrated, but a value had to change: archive the original. */
    protected function note(object $row, string $reason, bool $blocking = false): Reject
    {
        return new Reject($reason, $row, false, $blocking);
    }

    /** "m-Y" (e.g. "07-2025") -> "2025-07-01"; null when the text is not a valid month. */
    protected function monthToPeriod(?string $month): ?string
    {
        if ($month === null || ! preg_match('/^(\d{1,2})-(\d{4})$/', trim($month), $m)) {
            return null;
        }
        $mm = (int) $m[1];
        if ($mm < 1 || $mm > 12) {
            return null;
        }

        return sprintf('%04d-%02d-01', (int) $m[2], $mm);
    }

    /** The values the adapter will rebuild from a period, exactly like the old code wrote them. */
    protected function periodTexts(string $period): array
    {
        $t = strtotime($period);

        return [date('m-Y', $t), date('F Y', $t)];
    }

    /** @var array<string, array<string, true>> */
    private array $claimed = [];

    /**
     * Unique-among-live-rows guard: returns false when the same value was
     * already used by an earlier live row (the new UNIQUE key would reject it).
     */
    protected function claim(string $set, object $row, ?string $value, bool $caseInsensitive = true): bool
    {
        if ($value === null || ($row->deleted_at ?? null) !== null) {
            return true;
        }
        // approximate utf8mb4_unicode_ci: case/accent-insensitive, trailing spaces ignored
        $k = $value;
        if ($caseInsensitive) {
            $k = rtrim($value, ' ');
            if (class_exists(\Transliterator::class)) {
                $k = \Transliterator::create('Any-Latin; Latin-ASCII')?->transliterate($k) ?? $k;
            }
            $k = mb_strtolower($k);
        }
        if (isset($this->claimed[$set][$k])) {
            return false;
        }
        $this->claimed[$set][$k] = true;

        return true;
    }

    /** All ids of a legacy table (small lookups only). */
    protected function legacyIds(string $table): array
    {
        return array_fill_keys($this->ctx->legacy->table($table)->pluck('id')->map(fn ($v) => (string) $v)->all(), true);
    }

    protected function isZero(mixed $v): bool
    {
        return $v === null || $v === '' || (string) $v === '0';
    }
}
