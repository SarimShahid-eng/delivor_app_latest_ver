<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: writes rejected_<legacy table>.csv and
| keeps the rows that go to legacy_archived_rows. Never throws on bad data.
*/

namespace App\Migration\Legacy;

use App\Migration\Legacy\Support\Reject;

final class RejectLogger
{
    /** @var array<string, resource> */
    private array $files = [];

    /** @var array<string, int> */
    private array $counts = [];

    /** @var array<string, int> rows NOT migrated */
    private array $dropped = [];

    /** @var array<string, int> */
    private array $blocking = [];

    /** @var array<string, array<string, int>> table => reason => count */
    private array $reasons = [];

    /** archived rows waiting to be written (legacy_archived_rows) */
    private array $archive = [];

    public function __construct(private string $dir, private bool $writeFiles = true)
    {
    }

    public function log(string $sourceTable, Reject $reject): void
    {
        $row = (array) $reject->row;
        $id = $row['id'] ?? null;
        $payload = json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRESERVE_ZERO_FRACTION);

        if ($this->writeFiles) {
            if (! isset($this->files[$sourceTable])) {
                $this->files[$sourceTable] = fopen($this->dir."/rejected_{$sourceTable}.csv", 'w');
                fputcsv($this->files[$sourceTable], ['source_id', 'row_migrated', 'needs_decision', 'reason', 'original_row_json'], ',', '"', '');
            }
            fputcsv($this->files[$sourceTable], [$id, $reject->wholeRow ? 'no' : 'yes (value changed)', $reject->blocking ? 'yes' : 'no', $reject->reason, $payload], ',', '"', '');
        }

        $this->counts[$sourceTable] = ($this->counts[$sourceTable] ?? 0) + 1;
        if ($reject->wholeRow) {
            $this->dropped[$sourceTable] = ($this->dropped[$sourceTable] ?? 0) + 1;
        }
        if ($reject->blocking) {
            $this->blocking[$sourceTable] = ($this->blocking[$sourceTable] ?? 0) + 1;
        }
        // the report groups reasons by pattern ("task_id N does not exist"); the CSV keeps the exact text
        $pattern = preg_replace(['/\b\d+\b/', "/'[^']*'/"], ['N', "'…'"], $reject->reason);
        $this->reasons[$sourceTable][$pattern] = ($this->reasons[$sourceTable][$pattern] ?? 0) + 1;

        $this->archive[] = [
            'source_table' => $sourceTable,
            'source_id' => is_numeric($id) ? (string) $id : null,
            'reason' => mb_substr($reject->reason, 0, 255),
            'payload' => $payload,
        ];
    }

    /** Hands over archived rows in batches (memory stays flat). */
    public function drainArchive(): array
    {
        $rows = $this->archive;
        $this->archive = [];

        return $rows;
    }

    public function pendingArchive(): int
    {
        return count($this->archive);
    }

    public function count(string $table): int
    {
        return $this->counts[$table] ?? 0;
    }

    public function dropped(string $table): int
    {
        return $this->dropped[$table] ?? 0;
    }

    public function blocking(string $table): int
    {
        return $this->blocking[$table] ?? 0;
    }

    public function reasons(string $table): array
    {
        return $this->reasons[$table] ?? [];
    }

    public function totalBlocking(): int
    {
        return array_sum($this->blocking);
    }

    public function close(): void
    {
        foreach ($this->files as $f) {
            fclose($f);
        }
        $this->files = [];
    }
}
