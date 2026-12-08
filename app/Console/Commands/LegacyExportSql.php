<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: php artisan legacy:export-sql
| Reads the OLD database (read-only connection `legacy`, OLD_DB_*) and writes
| ONE .sql file with all data converted to the new schema, plus
| rejected_<table>.csv and migration_report.md, in storage/app/legacy-export/.
*/

namespace App\Console\Commands;

use App\Console\Commands\Concerns\RunsLegacyConversion;
use App\Migration\Legacy\Writers\NullWriter;
use App\Migration\Legacy\Writers\SqlFileWriter;
use Illuminate\Console\Command;

class LegacyExportSql extends Command
{
    use RunsLegacyConversion;

    protected $signature = 'legacy:export-sql
        {--dry-run : convert and report only, write no .sql file}
        {--tables= : comma separated OLD table names (their parents are read, not exported)}
        {--chunk=1000 : rows per read / per INSERT statement}
        {--output= : output directory, or the full path of the .sql file}
        {--with-schema : put database/legacy/new_schema.sql at the top of the file}';

    protected $description = 'Convert the old database into one importable .sql file for the new schema (GRK AFRIDI)';

    public function handle(): int
    {
        $legacy = $this->legacy();
        $dir = $this->outputDir();
        $stamp = now()->format('Ymd_His');
        $opt = (string) $this->option('output');
        $file = str_ends_with(strtolower($opt), '.sql') ? $opt : $dir."/migration_{$stamp}.sql";

        $dry = (bool) $this->option('dry-run');
        $schema = $this->option('with-schema') ? file_get_contents(database_path('legacy/new_schema.sql')) : null;
        $writer = $dry ? new NullWriter : new SqlFileWriter($file, $legacy->getPdo(), $schema);

        $this->info(($dry ? 'DRY RUN — ' : '').'Reading '.$this->describe($legacy).' (read-only)');
        [$report, $rejects] = $this->convert($legacy, $writer, $dir, $dry ? 'legacy:export-sql --dry-run (nothing written)' : 'legacy:export-sql');

        if (! $dry) {
            $writer->finish(['source' => $this->describe($legacy), 'generated_at' => now()->format('Y-m-d H:i:s'), 'counts' => $report->written]);
            $report->meta['SQL file'] = basename($file).' ('.number_format(filesize($file) / 1048576, 2).' MB)';
        }
        $ok = $this->selfCheck($report);
        $report->write($dir.'/migration_report.md', $dry ? 'dry-run' : 'export');
        $this->printSummary($report);

        $this->newLine();
        $this->line('Report : '.$dir.'/migration_report.md');
        if (! $dry) {
            $this->line('SQL    : '.$file);
        }
        if ($rejects->totalBlocking()) {
            $this->warn($rejects->totalBlocking().' row(s) need a decision — see "Needs decision" in the report and rejected_*.csv');
        }
        $this->line($ok ? '<info>RESULT: PASS</info>' : '<error>RESULT: FAIL</error>');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
