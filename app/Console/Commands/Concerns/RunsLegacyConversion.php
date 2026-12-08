<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: code shared by legacy:export-sql and
| legacy:import, so both commands convert the data in exactly the same way.
*/

namespace App\Console\Commands\Concerns;

use App\Migration\Legacy\MigrationRunner;
use App\Migration\Legacy\RejectLogger;
use App\Migration\Legacy\Report;
use App\Migration\Legacy\Support\LegacyConnection;
use App\Migration\Legacy\Writers\Writer;
use Illuminate\Database\Connection;

trait RunsLegacyConversion
{
    protected function outputDir(): string
    {
        $opt = $this->option('output');
        $dir = $opt ? (str_ends_with(strtolower($opt), '.sql') ? dirname($opt) : $opt) : storage_path('app/legacy-export');
        if (! is_dir($dir) && ! mkdir($dir, 0775, true) && ! is_dir($dir)) {
            throw new \RuntimeException("Cannot create output directory {$dir}");
        }

        return rtrim($dir, '/');
    }

    protected function tablesOption(): ?array
    {
        $t = $this->option('tables');

        return $t ? array_values(array_filter(array_map('trim', explode(',', $t)))) : null;
    }

    protected function chunkOption(): int
    {
        return max(50, (int) ($this->option('chunk') ?: 1000));
    }

    protected function legacy(): Connection
    {
        $c = LegacyConnection::get();
        $c->getPdo(); // fail early with a clear message when OLD_DB_* is wrong

        return $c;
    }

    protected function describe(Connection $c): string
    {
        $cfg = $c->getConfig();

        return ($cfg['username'] ?? '?').'@'.($cfg['host'] ?? '?').':'.($cfg['port'] ?? '3306').'/'.$c->getDatabaseName();
    }

    /** Counts every legacy table before the run (the Verifier checks they never change). */
    protected function legacyCounts(Connection $legacy): array
    {
        $counts = [];
        foreach (MigrationRunner::ordered() as $m) {
            $counts[$m->sourceTable()] = $legacy->table($m->sourceTable())->count();
        }

        return $counts;
    }

    /** Runs the conversion. Returns [Report, RejectLogger]. */
    protected function convert(Connection $legacy, Writer $writer, string $dir, string $mode): array
    {
        // previous rejected_*.csv belong to an older run: replace them
        foreach (glob($dir.'/rejected_*.csv') ?: [] as $old) {
            unlink($old);
        }
        $report = new Report;
        $rejects = new RejectLogger($dir);
        $started = microtime(true);
        $report->meta = [
            'Mode' => $mode,
            'Source (old DB, read-only)' => $this->describe($legacy).' — MySQL '.$legacy->selectOne('SELECT VERSION() v')->v,
            'Started' => now()->format('Y-m-d H:i:s'),
            'Chunk size' => (string) $this->chunkOption(),
            'Tables option' => $this->option('tables') ?: 'all',
            'PHP / Laravel' => PHP_VERSION.' / '.app()->version(),
        ];

        $runner = new MigrationRunner($legacy, $writer, $rejects, $report, $this->chunkOption(), function (string $table, int $n, bool $done = false) {
            if ($done) {
                $this->line(sprintf('  <info>✔</info> %-28s %8d rows', $table, $n));
            } else {
                $this->line(sprintf('    %-28s %8d …', $table, $n));
            }
        });
        $runner->run($this->tablesOption());

        $report->meta['Duration'] = sprintf('%.1f s', microtime(true) - $started);
        $report->meta['Rows read'] = (string) array_sum(array_column($report->tables, 'source_rows'));
        $report->meta[str_contains($mode, 'dry-run') ? 'Rows that would be written (all new tables)' : 'Rows written (all new tables)'] = (string) array_sum($report->written);
        $report->meta['Rows not migrated (archived)'] = (string) array_sum(array_column($report->tables, 'dropped'));
        $report->meta['Rows needing a decision'] = (string) $rejects->totalBlocking();

        return [$report, $rejects];
    }

    /** Internal consistency (always available, also for --dry-run). */
    protected function selfCheck(Report $report): bool
    {
        $ok = true;
        foreach ($report->tables as $src => $t) {
            $pass = $t['source_rows'] === $t['migrated'] + $t['dropped'];
            $ok = $ok && $pass;
            if (! $pass) {
                $report->verification[] = ['check' => "rows `{$src}`", 'ok' => false, 'detail' => 'source != migrated + not migrated'];
            }
            foreach ($t['money'] as $col => $m) {
                $pass = bccomp($m['old'] ?? '0', bcadd($m['new'] ?? '0', $m['archived'] ?? '0', 6), 4) === 0;
                $ok = $ok && $pass;
                if (! $pass) {
                    $report->verification[] = ['check' => "total `{$src}.{$col}`", 'ok' => false, 'detail' => 'old != new + archived'];
                }
            }
        }
        array_unshift($report->verification, ['check' => 'every source row is migrated or archived; old = new + archived for every money column', 'ok' => $ok, 'detail' => count($report->tables).' tables']);

        return $ok;
    }

    protected function printSummary(Report $report): void
    {
        $rows = [];
        foreach ($report->tables as $src => $t) {
            $rows[] = [$src, $t['target'], $t['source_rows'], $t['migrated'], $t['dropped'], $t['blocking'] ?: '', sprintf('%.2fs', $t['seconds'])];
        }
        $this->table(['Old table', 'New table', 'Source', 'Migrated', 'Not migrated', 'Needs decision', 'Time'], $rows);
        foreach ($report->verification as $v) {
            $this->line(($v['ok'] ? '<info>PASS</info> ' : '<error>FAIL</error> ').$v['check'].' — '.$v['detail']);
        }
    }
}
