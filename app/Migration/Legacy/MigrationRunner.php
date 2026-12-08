<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: runs every table migrator in foreign-key
| dependency order and sends the converted rows to a Writer.
|
|  * one migrator per legacy table (Migrators/*Migrator.php)
|  * rows are streamed (lazyById) and buffered per new table up to --chunk rows
|  * rejected rows -> rejected_<table>.csv + legacy_archived_rows (spooled to a
|    temp file, written after all data, as the SQL-file layout requires)
|  * AUTO_INCREMENT of every new table = GREATEST(MAX(id)+1, the legacy
|    AUTO_INCREMENT, highest id referenced by an archived row + 1), so a new
|    record can never take an id that an old/archived record already used.
*/

namespace App\Migration\Legacy;

use App\Migration\Legacy\Contracts\TableMigrator;
use App\Migration\Legacy\Support\Output;
use App\Migration\Legacy\Support\Reject;
use App\Migration\Legacy\Support\TargetSchema;
use App\Migration\Legacy\Writers\Writer;
use Illuminate\Database\Connection;

final class MigrationRunner
{
    /** All migrators, one per legacy table. */
    public const MIGRATORS = [
        Migrators\UsersMigrator::class, Migrators\CompaniesMigrator::class, Migrators\AdminsMigrator::class,
        Migrators\RegionsMigrator::class, Migrators\TownsMigrator::class, Migrators\CustomersMigrator::class,
        Migrators\EmployeesMigrator::class, Migrators\GroupsMigrator::class, Migrators\CompanyGroupMigrator::class,
        Migrators\CustomerGroupMigrator::class, Migrators\ProductsMigrator::class, Migrators\StocksMigrator::class,
        Migrators\BonusPdfsMigrator::class, Migrators\TasksMigrator::class, Migrators\RegionTaskMigrator::class,
        Migrators\TaskTargetsMigrator::class, Migrators\TaskWorkflowsMigrator::class, Migrators\RegionTaskWorkflowMigrator::class,
        Migrators\TaskWorkflowTargetsMigrator::class, Migrators\EmployeeTargetsMigrator::class, Migrators\OrdersMigrator::class,
        Migrators\OrderItemsMigrator::class, Migrators\OrderReturnsMigrator::class, Migrators\OrderReturnItemsMigrator::class,
        Migrators\VendorClaimsMigrator::class, Migrators\VendorClaimItemsMigrator::class, Migrators\BookedOrdersMigrator::class,
        Migrators\BookedOrderItemsMigrator::class, Migrators\BookedOrderImportsMigrator::class, Migrators\PoliciesMigrator::class,
        Migrators\AppVersionsMigrator::class, Migrators\ApiLogsMigrator::class, Migrators\SitesMigrator::class,
        Migrators\LocationsMigrator::class, Migrators\PasswordResetsMigrator::class, Migrators\MigrationsMigrator::class,
        Migrators\FailedJobsMigrator::class,
    ];

    /** Foreign keys of legacy rows: used to protect ids referenced by ARCHIVED rows. legacy table => [legacy column => new table] */
    public const REFERENCES = [
        'company_task' => ['task_id' => 'tasks', 'company_id' => 'companies'],
        'company_task_workflow' => ['task_workflow_id' => 'task_workflows', 'company_id' => 'companies'],
        'companies_groups' => ['groups_id' => 'groups', 'companies_id' => 'companies'],
        'customers_groups' => ['groups_id' => 'groups', 'customers_id' => 'customers'],
        'regions_tasks' => ['regions_id' => 'regions', 'tasks_id' => 'tasks'],
        'regions_task_workflow' => ['region_id' => 'regions', 'task_workflow_id' => 'task_workflows'],
        'customers' => ['u_id' => 'users', 'region_id' => 'regions', 'town_id' => 'towns'],
        'employee' => ['u_id' => 'users'],
        'town' => ['rout_id' => 'regions'],
        'tasks' => ['employee_id' => 'employees', 'groups_id' => 'groups'],
        'task_workflow' => ['employee_id' => 'employees', 'groups_id' => 'groups'],
        'employee_target' => ['user_id' => 'employees'],
        'orders' => ['customer_id' => 'customers', 'employee_id' => 'employees'],
        'order_details' => ['order_id' => 'orders', 'item_id' => 'products'],
        'order_return' => ['customer_id' => 'customers', 'lifted_by' => 'employees'],
        'order_return_details' => ['order_id' => 'order_returns', 'item_id' => 'products'],
        'vendor_claim_orders' => ['company_id' => 'companies'],
        'vendor_claim_order_details' => ['vendor_claim_order_id' => 'vendor_claims', 'item_id' => 'products'],
        'products' => ['company_id' => 'companies', 'sub_company_id' => 'companies'],
        'admins' => ['added_by_id' => 'admins', 'company_id' => 'companies'],
    ];

    /** @var array<string, int> new table => highest id referenced by an archived row */
    private array $archivedRefs = [];

    /** @var array<string, list<array>> */
    private array $buffers = [];

    private $spool;

    private int $archiveId = 0;

    public function __construct(
        private Connection $legacy,
        private Writer $writer,
        private RejectLogger $rejects,
        private Report $report,
        private int $chunk = 1000,
        private ?\Closure $progress = null,
    ) {
    }

    /** @return list<TableMigrator> in dependency order */
    public static function ordered(?array $only = null): array
    {
        $all = [];
        foreach (self::MIGRATORS as $class) {
            $m = new $class;
            $all[$m->sourceTable()] = $m;
        }
        if ($only) {
            if ($unknown = array_diff($only, array_keys($all))) {
                throw new \InvalidArgumentException('Unknown legacy table(s): '.implode(', ', $unknown).'. Valid: '.implode(', ', array_keys($all)));
            }
        }

        $done = [];
        $visiting = [];
        $visit = function (string $t) use (&$visit, &$done, &$visiting, $all) {
            if (isset($done[$t])) {
                return;
            }
            if (isset($visiting[$t])) {
                throw new \LogicException("Circular dependency at [$t]");
            }
            $visiting[$t] = true;
            foreach ($all[$t]->dependsOn() as $d) {
                $visit($d);
            }
            $done[$t] = $all[$t];
        };
        foreach (array_keys($all) as $t) {
            $visit($t);
        }

        return array_values($done);
    }

    /** Legacy tables needed (transitively) to convert $only. */
    private static function closure(array $only): array
    {
        $map = [];
        foreach (self::ordered() as $m) {
            $map[$m->sourceTable()] = $m->dependsOn();
        }
        $need = [];
        $add = function ($t) use (&$add, &$need, $map) {
            if (isset($need[$t])) {
                return;
            }
            $need[$t] = true;
            foreach ($map[$t] as $d) {
                $add($d);
            }
        };
        foreach ($only as $t) {
            $add($t);
        }

        return $need;
    }

    public function run(?array $only = null): void
    {
        $ids = new IdMap;
        $ctx = new MigrationContext($this->legacy, $ids, $this->chunk);
        $needed = $only ? self::closure($only) : null;
        $this->spool = tmpfile();

        $this->writer->begin([]);

        foreach (self::ordered($only) as $m) {
            $src = $m->sourceTable();
            if ($needed !== null && ! isset($needed[$src])) {
                continue;
            }
            // parents of the selected tables are read only to know which ids exist
            $write = $only === null || in_array($src, $only, true);
            $m->setContext($ctx);
            $this->migrateTable($m, $ids, $write);
            if (isset($this->report->tables[$src])) {   // GRK AFRIDI — 2026-12-07: parents read for --tables are not reported
                $this->report->tables[$src]['warnings'] = $ctx->warnings[$src] ?? [];
            }
        }

        // legacy_archived_rows after all data (SQL file layout)
        $this->drainArchive();
        rewind($this->spool);
        $rows = [];
        while (($line = fgets($this->spool)) !== false) {
            $rows[] = json_decode($line, true);
            if (count($rows) >= $this->chunk) {
                $this->emit('legacy_archived_rows', $rows);
                $rows = [];
            }
        }
        $this->emit('legacy_archived_rows', $rows);
        fclose($this->spool);

        $this->writer->commit();
        $this->writer->after($this->autoIncrementStatements($ids, $only === null));
        $this->rejects->close();
    }

    private function migrateTable(TableMigrator $m, IdMap $ids, bool $write): void
    {
        $src = $m->sourceTable();
        $target = $m->targetTable();
        $money = $m->moneyColumns();
        $t0 = microtime(true);
        if ($write) {
            $this->report->start($src, $target);
        }
        $refs = self::REFERENCES[$src] ?? [];
        $n = 0;

        foreach ($m->source() as $row) {
            $n++;
            $migrated = false;
            $whole = null;
            foreach ($m->transform($row) as $item) {
                if ($item instanceof Output) {
                    $migrated = $migrated || $item->table === $target;
                    $this->accept($item, $ids, $write, $target, $src, $money);
                } elseif ($item instanceof Reject) {
                    if (! $write) {
                        continue;
                    }
                    $this->rejects->log($src, $item);
                    if ($item->wholeRow) {
                        $whole = $item;
                        foreach ($refs as $col => $table) {
                            $v = $row->{$col} ?? null;
                            if (is_numeric($v) && (int) $v > 0) {
                                $this->archivedRefs[$table] = max($this->archivedRefs[$table] ?? 0, (int) $v);
                            }
                        }
                    }
                }
            }
            if (! $migrated && ! $whole) {
                throw new \LogicException("Migrator for [$src] neither converted nor rejected row ".json_encode($row));
            }
            if ($write) {
                $this->report->tables[$src]['source_rows']++;
                foreach ($money as $old => $new) {
                    $this->report->addMoney($src, $old, 'old', $row->{$old} ?? null);
                    if ($whole) {
                        $this->report->addMoney($src, $old, 'archived', $row->{$old} ?? null);
                    }
                }
                if ($this->rejects->pendingArchive() >= $this->chunk) {
                    $this->drainArchive();
                }
            }
            if ($this->progress && $n % 5000 === 0) {
                ($this->progress)($src, $n);
            }
        }

        foreach ($m->after() as $item) {
            if ($item instanceof Output) {
                $this->accept($item, $ids, $write, $target, $src, []);
            }
        }
        $this->flushAll();

        if ($write) {
            $t = &$this->report->tables[$src];
            $t['dropped'] = $this->rejects->dropped($src);
            $t['rejected'] = $this->rejects->count($src);
            $t['blocking'] = $this->rejects->blocking($src);
            $t['migrated'] = $t['source_rows'] - $t['dropped'];
            $t['reasons'] = $this->rejects->reasons($src);
            $t['seconds'] = microtime(true) - $t0;
            if ($this->progress) {
                ($this->progress)($src, $t['source_rows'], true);
            }
        }
    }

    private function accept(Output $o, IdMap $ids, bool $write, string $target, string $src, array $money): void
    {
        $row = TargetSchema::normalise($o->table, $o->row);
        if (array_key_exists('id', $row) && $row['id'] !== null) {
            $ids->add($o->table, $row['id']);
        }
        if (! $write) {
            return;
        }
        if ($o->table === $target && $o->counts) {
            foreach ($money as $old => $new) {
                $this->report->addMoney($src, $old, 'new', $row[$new] ?? null);
            }
        }
        $this->buffers[$o->table][] = $row;
        if (count($this->buffers[$o->table]) >= $this->chunk) {
            $this->emit($o->table, $this->buffers[$o->table]);
            $this->buffers[$o->table] = [];
        }
    }

    private function flushAll(): void
    {
        foreach ($this->buffers as $table => $rows) {
            $this->emit($table, $rows);
        }
        $this->buffers = [];
    }

    private function emit(string $table, array $rows): void
    {
        if (! $rows) {
            return;
        }
        $this->writer->insert($table, $rows);
        $this->report->written($table, count($rows));
    }

    private function drainArchive(): void
    {
        foreach ($this->rejects->drainArchive() as $a) {
            $a = TargetSchema::normalise('legacy_archived_rows', ['id' => ++$this->archiveId] + $a);
            fwrite($this->spool, json_encode($a, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE)."\n");
        }
    }

    /** @return list<string> ALTER TABLE ... AUTO_INCREMENT statements */
    private function autoIncrementStatements(IdMap $ids, bool $full): array
    {
        $legacyAi = [];
        foreach ($this->legacy->select('SELECT TABLE_NAME AS t, AUTO_INCREMENT AS ai FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') as $r) {
            $legacyAi[$r->t] = (int) $r->ai;
        }
        $sourceOf = [];
        foreach (self::ordered() as $m) {
            $sourceOf[$m->targetTable()] = $m->sourceTable();
        }

        $out = [];
        foreach (TargetSchema::TABLES as $table => $cols) {
            if (! isset($cols['id']) || $table === 'permissions') {
                continue;
            }
            if (! $full && ! isset($this->report->written[$table])) {
                continue;
            }
            $max = $ids->maxId($table);
            if ($table === 'legacy_archived_rows') {
                $max = $this->archiveId;
            }
            $value = max($max + 1, $legacyAi[$sourceOf[$table] ?? ''] ?? 1, ($this->archivedRefs[$table] ?? 0) + 1);
            $why = [];
            if ($value > $max + 1) {
                $why[] = ($legacyAi[$sourceOf[$table] ?? ''] ?? 0) === $value ? 'legacy AUTO_INCREMENT' : 'id referenced by archived rows';
            }
            $this->report->autoIncrement[$table] = ['max_id' => $max, 'value' => $value, 'why' => $why];
            $out[] = "ALTER TABLE `{$table}` AUTO_INCREMENT = {$value};";
        }

        return $out;
    }
}
