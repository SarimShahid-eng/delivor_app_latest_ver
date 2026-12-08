<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: remembers what has been converted.
|
| Old IDs are KEPT in every table, so this is not an old->new translation
| table: it records which IDs exist in the new database (to detect orphans
| before a foreign key would reject them) and the business-code lookups
| (customer_code, emp_code, product_code, invoice_number -> id).
*/

namespace App\Migration\Legacy;

final class IdMap
{
    /** @var array<string, array<int|string, true>> table => [id => true] */
    private array $ids = [];

    /** @var array<string, array<string, int>> lookup name => [code => id] */
    private array $codes = [];

    /** @var array<string, array<int|string, mixed>> table => [id => extra value] */
    private array $meta = [];

    public function add(string $table, int|string $id, mixed $meta = null): void
    {
        $this->ids[$table][(string) $id] = true;
        if ($meta !== null) {
            $this->meta[$table][(string) $id] = $meta;
        }
    }

    public function has(string $table, int|string|null $id): bool
    {
        return $id !== null && isset($this->ids[$table][(string) $id]);
    }

    public function meta(string $table, int|string $id): mixed
    {
        return $this->meta[$table][(string) $id] ?? null;
    }

    public function count(string $table): int
    {
        return isset($this->ids[$table]) ? count($this->ids[$table]) : 0;
    }

    public function maxId(string $table): int
    {
        return empty($this->ids[$table]) ? 0 : (int) max(array_map('intval', array_keys($this->ids[$table])));
    }

    /** Register a code; when $preferIfLive the live row wins over a soft-deleted one. */
    public function addCode(string $lookup, ?string $code, int $id, bool $live = true): void
    {
        if ($code === null || $code === '') {
            return;
        }
        if (! isset($this->codes[$lookup][$code]) || $live) {
            $this->codes[$lookup][$code] = $id;
        }
    }

    public function code(string $lookup, ?string $code): ?int
    {
        return ($code === null || $code === '') ? null : ($this->codes[$lookup][$code] ?? null);
    }

    public function hasCode(string $lookup, ?string $code): bool
    {
        return $this->code($lookup, $code) !== null;
    }
}
