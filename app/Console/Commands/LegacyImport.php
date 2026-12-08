<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: php artisan legacy:import --fresh
| Creates the new schema (database/legacy/new_schema.sql) in the NEW database
| (the normal DB_* connection), loads the converted data directly, runs the
| verification and prints a PASS / FAIL summary.
|
| Safety: the OLD database is only read (read-only session + SELECT-only
| guard). The command refuses to run when DB_* points at the old database.
*/

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsLegacyConversion;
use App\Migration\Legacy\Verifier;
use App\Migration\Legacy\Writers\DatabaseWriter;
use App\Migration\Legacy\Writers\NullWriter;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;

class LegacyImport extends Command
{
    use RunsLegacyConversion;

    protected $signature = 'legacy:import
        {--fresh : (re)create the new schema first — DROPS every table of the NEW database}
        {--dry-run : convert and report only, write nothing}
        {--tables= : comma separated OLD table names (practice / debugging only)}
        {--chunk=1000 : rows per read / per INSERT statement}
        {--output= : directory for migration_report.md and rejected_*.csv}
        {--force : do not ask for confirmation}';

    protected $description = 'Convert the old database straight into the new database and verify it (GRK AFRIDI)';

    /** tables that only exist in the OLD schema */
    private const OLD_SCHEMA_MARKERS = ['company_task', 'employee', 'order_details', 'town', 'android_versions'];

    public function handle(): int
    {
        $legacy = $this->legacy();
        $new = DB::connection();
        $dir = $this->outputDir();
        $dry = (bool) $this->option('dry-run');

        if ($reason = $this->unsafeTarget($legacy, $new)) {
            $this->error('STOPPED: '.$reason);

            return self::FAILURE;
        }
        $this->info('Old DB (read-only): '.$this->describe($legacy));
        $this->info('New DB            : '.$this->describe($new));

        if ($dry) {
            [$report] = $this->convert($legacy, new NullWriter, $dir, 'legacy:import --dry-run (nothing written)');
            $ok = $this->selfCheck($report);
            $report->write($dir.'/migration_report.md', 'dry-run');
            $this->printSummary($report);
            $this->line($ok ? '<info>RESULT: PASS (dry run)</info>' : '<error>RESULT: FAIL</error>');

            return $ok ? self::SUCCESS : self::FAILURE;
        }

        $existing = $this->tablesOf($new);
        if ($this->option('fresh')) {
            if ($existing && ! $this->option('force') && ! $this->confirm('This DROPS all '.count($existing).' tables of '.$new->getDatabaseName().' (the NEW database) and recreates them. Continue?')) {
                return self::FAILURE;
            }
            $this->createSchema($new, $existing);
        } elseif (! in_array('legacy_archived_rows', $existing, true)) {
            $this->error('The new schema is not there. Run with --fresh.');

            return self::FAILURE;
        } elseif ($new->table('users')->exists()) {
            $this->error('The new database already has data. Run with --fresh to start again.');

            return self::FAILURE;
        }

        $before = $this->legacyCounts($legacy);
        [$report, $rejects] = $this->convert($legacy, new DatabaseWriter($new), $dir, 'legacy:import --fresh');
        $report->meta['Target (new DB)'] = $this->describe($new).' — MySQL '.$new->selectOne('SELECT VERSION() v')->v;

        $this->info('Verifying …');
        $ok = $this->selfCheck($report);
        $ok = (new Verifier($legacy, $new, $report, $this->chunkOption()))->run($before) && $ok;
        $report->write($dir.'/migration_report.md', 'import');
        $this->printSummary($report);

        $this->newLine();
        $this->line('Report: '.$dir.'/migration_report.md');
        if ($rejects->totalBlocking()) {
            $this->warn($rejects->totalBlocking().' row(s) need a decision — see the report and rejected_*.csv');
        }
        $this->line($ok ? '<info>RESULT: PASS</info>' : '<error>RESULT: FAIL — do not switch the app to the new database</error>');

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function unsafeTarget(Connection $legacy, Connection $new): ?string
    {
        $l = $legacy->getConfig();
        $n = $new->getConfig();
        if (($n['driver'] ?? '') !== 'mysql' && ($n['driver'] ?? '') !== 'mariadb') {
            return 'DB_CONNECTION must be mysql (or mariadb).';
        }
        $sameServer = strtolower((string) $l['host']) === strtolower((string) $n['host']) && (string) ($l['port'] ?? 3306) === (string) ($n['port'] ?? 3306);
        if ($sameServer && $legacy->getDatabaseName() === $new->getDatabaseName()) {
            return 'DB_DATABASE is the OLD database ('.$new->getDatabaseName().'). Point DB_* at a new, empty database.';
        }
        if ($old = array_intersect(self::OLD_SCHEMA_MARKERS, $this->tablesOf($new))) {
            return 'the target database contains old-schema tables ('.implode(', ', $old).'). It looks like a copy of the OLD database — use a new, empty database.';
        }

        return null;
    }

    private function tablesOf(Connection $c): array
    {
        return array_map(fn ($r) => $r->t, $c->select('SELECT TABLE_NAME t FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() ORDER BY 1'));
    }

    private function createSchema(Connection $new, array $existing): void
    {
        $new->statement('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($existing as $t) {
            $new->statement('DROP TABLE IF EXISTS `'.str_replace('`', '', $t).'`');
        }
        $sql = file_get_contents(database_path('legacy/new_schema.sql'));
        $sql = preg_replace('/^\s*--.*$/m', '', $sql);
        $n = 0;
        foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
            if (trim($stmt) !== '') {
                $new->unprepared($stmt);
                $n++;
            }
        }
        $new->statement('SET FOREIGN_KEY_CHECKS = 1');
        $this->info("Schema created ({$n} statements, ".count($this->tablesOf($new)).' tables).');
    }
}
