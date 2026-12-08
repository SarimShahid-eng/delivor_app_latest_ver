<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: per-table statistics and
| storage/app/legacy-export/migration_report.md
*/

namespace App\Migration\Legacy;

final class Report
{
    /** @var array<string, array> */
    public array $tables = [];

    /** @var array<string, int> new table => rows written */
    public array $written = [];

    public array $verification = [];

    public array $meta = [];

    /** @var array<string, array{max_id:int, value:int, why:list<string>}> */
    public array $autoIncrement = [];

    public function start(string $source, string $target): void
    {
        $this->tables[$source] = [
            'target' => $target, 'source_rows' => 0, 'migrated' => 0, 'rejected' => 0, 'dropped' => 0, 'blocking' => 0,
            'reasons' => [], 'money' => [], 'seconds' => 0.0, 'warnings' => [], 'extra' => [],
        ];
    }

    public function addMoney(string $source, string $col, string $kind, ?string $value): void
    {
        if ($value === null || $value === '') {
            return;
        }
        $v = self::num($value);
        $this->tables[$source]['money'][$col][$kind] = bcadd($this->tables[$source]['money'][$col][$kind] ?? '0', $v, 6);
    }

    public static function num(string|int|float $v): string
    {
        $s = (string) $v;
        if (preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            return $s;
        }

        return sprintf('%.6F', (float) $s);
    }

    public function written(string $table, int $n): void
    {
        $this->written[$table] = ($this->written[$table] ?? 0) + $n;
    }

    public function write(string $path, string $mode): void
    {
        $fmt = fn ($v) => $v === null ? '—' : rtrim(rtrim(number_format((float) $v, 2, '.', ','), '0'), '.');
        $md = "# Data conversion report\n\n";
        $md .= "GRK AFRIDI — Delivor legacy → new database conversion tool\n\n";
        $md .= "| | |\n|---|---|\n";
        foreach ($this->meta as $k => $v) {
            $md .= "| {$k} | {$v} |\n";
        }

        $tot = ['src' => 0, 'mig' => 0, 'rej' => 0, 'drop' => 0];
        $md .= "\n## Tables\n\n| Legacy table | New table | Source rows | Migrated | Rejected* | Not migrated (archived) | Needs decision | Duration |\n|---|---|---:|---:|---:|---:|---:|---:|\n";
        foreach ($this->tables as $src => $t) {
            $md .= sprintf("| `%s` | `%s` | %d | %d | %d | %d | %s | %.2fs |\n", $src, $t['target'], $t['source_rows'], $t['migrated'], $t['rejected'], $t['dropped'], $t['blocking'] ? '**'.$t['blocking'].'**' : '0', $t['seconds']);
            $tot['src'] += $t['source_rows'];
            $tot['mig'] += $t['migrated'];
            $tot['rej'] += $t['rejected'];
            $tot['drop'] += $t['dropped'];
        }
        $md .= sprintf("| **Total** | | **%d** | **%d** | **%d** | **%d** | | |\n", $tot['src'], $tot['mig'], $tot['rej'], $tot['drop']);
        $md .= "\n\\* *Rejected* = every row listed in `rejected_<table>.csv`. It includes rows that WERE migrated with one value changed (column *row_migrated = yes*); *Not migrated* rows are only in `legacy_archived_rows`. Source = migrated + not migrated for every table.\n";

        $md .= "\n## Rows written per new table\n\n| New table | Rows |\n|---|---:|\n";
        foreach ($this->written as $t => $n) {
            $md .= "| `{$t}` | {$n} |\n";
        }

        $md .= "\n## Money / quantity totals (old vs new)\n\n`old = new + archived` must hold for every column.\n\n| Legacy table.column | Old total | New total | Archived (not migrated) | Check |\n|---|---:|---:|---:|---|\n";
        foreach ($this->tables as $src => $t) {
            foreach ($t['money'] as $col => $m) {
                $old = $m['old'] ?? '0';
                $new = $m['new'] ?? '0';
                $arc = $m['archived'] ?? '0';
                $ok = bccomp($old, bcadd($new, $arc, 6), 4) === 0;
                $md .= "| `{$src}.{$col}` | ".$fmt($old).' | '.$fmt($new).' | '.$fmt($arc).' | '.($ok ? 'OK' : '**MISMATCH**')." |\n";
            }
        }

        $md .= "\n## Reasons and warnings\n\n";
        $any = false;
        foreach ($this->tables as $src => $t) {
            if (! $t['reasons'] && ! $t['warnings'] && ! $t['extra']) {
                continue;
            }
            $any = true;
            $md .= "### `{$src}`\n\n";
            foreach ($t['reasons'] as $r => $n) {
                $md .= "- {$n} × {$r}\n";
            }
            foreach (array_unique($t['warnings']) as $w) {
                $md .= "- ⚠ {$w}\n";
            }
            foreach ($t['extra'] as $e) {
                $md .= "- {$e}\n";
            }
            $md .= "\n";
        }
        if (! $any) {
            $md .= "None.\n";
        }

        if ($this->autoIncrement) {
            $md .= "\n## AUTO_INCREMENT (next id of every new table)\n\nRule: GREATEST(MAX(id)+1, legacy AUTO_INCREMENT, highest id referenced by an archived row + 1). Only tables where the value is above MAX(id)+1 are listed.\n\n| New table | MAX(id) | Next id | Why higher than MAX(id)+1 |\n|---|---:|---:|---|\n";
            $listed = 0;
            foreach ($this->autoIncrement as $t => $a) {
                if ($a['value'] > $a['max_id'] + 1) {
                    $md .= "| `{$t}` | {$a['max_id']} | {$a['value']} | ".implode(', ', $a['why'])." |\n";
                    $listed++;
                }
            }
            $md .= $listed ? '' : "| — | | | all tables use MAX(id)+1 |\n";
        }

        if ($this->verification) {
            $md .= "\n## Verification\n\n| Check | Result | Detail |\n|---|---|---|\n";
            foreach ($this->verification as $v) {
                $md .= '| '.$v['check'].' | '.($v['ok'] ? 'PASS' : '**FAIL**').' | '.str_replace('|', '\\|', $v['detail'])." |\n";
            }
        }

        file_put_contents($path, $md);
    }
}
