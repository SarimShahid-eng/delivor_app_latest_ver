<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: checks the NEW database after
| `legacy:import`. Every check is written to the report as PASS / FAIL.
|
|  1. row counts   : new rows = migrated rows (+ generated placeholders)
|  2. old DB intact: legacy row counts are the same before and after
|  3. ids kept     : every id in a new table exists in the legacy table
|  4. values       : every copied column of every row is identical
|                    (except the documented 0 -> NULL / month -> period changes)
|  5. money totals : SUM in the new DB = migrated total; old = new + archived
|  6. logins       : user_name -> same user id, identical bcrypt hash,
|                    api_token, device_token, is_active; employee password
|                    (simple_password source) and device_token identical
|  7. foreign keys : no orphan in any FK of the new schema
|  8. unique keys  : no duplicate in any UNIQUE index
|  9. AUTO_INCREMENT >= planned value
| 10. archive      : legacy_archived_rows = rejected rows
*/

namespace App\Migration\Legacy;

use App\Migration\Legacy\Support\TargetSchema;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Hash;

final class Verifier
{
    public function __construct(private Connection $legacy, private Connection $new, private Report $report, private int $chunk = 1000)
    {
    }

    public function run(array $legacyCountsBefore): bool
    {
        try {
            $this->new->statement('SET SESSION information_schema_stats_expiry = 0');   // MySQL 8: fresh AUTO_INCREMENT values
        } catch (\Throwable) {
            // MariaDB: no such variable, values are always fresh
        }
        $ok = true;
        $ctx = new MigrationContext($this->legacy, new IdMap, $this->chunk);

        foreach (MigrationRunner::ordered() as $m) {
            $src = $m->sourceTable();
            if (! isset($this->report->tables[$src])) {
                continue;
            }
            $m->setContext($ctx);
            $t = $this->report->tables[$src];
            $target = $m->targetTable();

            // 2. legacy table untouched
            $now = $this->legacy->table($src)->count();
            $ok &= $this->check("old `{$src}` unchanged", $now === ($legacyCountsBefore[$src] ?? -1) && $now === $t['source_rows'], "before {$legacyCountsBefore[$src]}, after {$now}, read {$t['source_rows']}");

            // 1. counts
            $generated = $target === 'companies' ? $this->new->table('companies')->where('is_placeholder', 1)->count() : 0;
            $newCount = $this->new->table($target)->count();
            $ok &= $this->check("rows `{$target}`", $newCount === $t['migrated'] + $generated, "new {$newCount} = migrated {$t['migrated']}".($generated ? " + {$generated} placeholders" : '')." (source {$t['source_rows']}, not migrated {$t['dropped']})");

            // 3 + 4. ids and values
            if ($m->keepsIds() && $t['migrated'] > 0) {
                [$missing, $diffs] = $this->compareRows($m);
                $ok &= $this->check("ids kept `{$target}`", $missing === 0, $missing ? "{$missing} ids not found in the old table" : 'every id comes from the old table');
                $bad = array_diff_key($diffs, array_flip($m->changedColumns()));
                $info = array_intersect_key($diffs, array_flip($m->changedColumns()));
                $ok &= $this->check("values `{$target}`", ! $bad, $bad ? 'different: '.json_encode($bad) : 'all copied columns identical'.($info ? '; documented changes: '.json_encode($info) : ''));
            }

            // 5. money
            foreach ($m->moneyColumns() as $old => $new) {
                // exact decimal sums (plain DOUBLE columns would otherwise add float noise)
                $sumNew = (string) ($this->new->table($target)->selectRaw("SUM(CAST(`{$new}` AS DECIMAL(36,6))) s")->value('s') ?? '0');
                $exp = $t['money'][$old]['new'] ?? '0';
                $oldSum = (string) ($this->legacy->table($src)->selectRaw("SUM(CAST(`{$old}` AS DECIMAL(36,6))) s")->value('s') ?? '0');
                $arch = $t['money'][$old]['archived'] ?? '0';
                $pass = bccomp(Report::num($sumNew), $exp, 2) === 0 && bccomp(Report::num($oldSum), bcadd($exp, $arch, 6), 2) === 0;
                $ok &= $this->check("total `{$src}.{$old}`", $pass, "old {$oldSum} = new {$sumNew} + archived {$arch}");
            }
        }

        $ok &= $this->checkLogins();
        $ok &= $this->checkForeignKeys();
        $ok &= $this->checkUniques();
        $ok &= $this->checkAutoIncrement();

        $archived = $this->new->table('legacy_archived_rows')->count();
        $expected = array_sum(array_column($this->report->tables, 'rejected'));
        $ok &= $this->check('legacy_archived_rows', $archived === $expected, "{$archived} archived = {$expected} rejected");

        return (bool) $ok;
    }

    /** @return array{0:int, 1:array<string,int>} */
    private function compareRows($m): array
    {
        $map = $m->columnMap();
        $missing = 0;
        $diffs = [];
        $target = $m->targetTable();
        $this->new->table($target)->select(array_values($map))->when($target === 'companies', fn ($q) => $q->where('is_placeholder', 0))
            ->orderBy('id')->chunk($this->chunk, function ($rows) use ($m, $map, &$missing, &$diffs) {
                $old = $this->legacy->table($m->sourceTable())->whereIn('id', $rows->pluck('id'))->get()->keyBy('id');
                foreach ($rows as $r) {
                    $o = $old[$r->id] ?? null;
                    if (! $o) {
                        $missing++;

                        continue;
                    }
                    foreach ($map as $lc => $nc) {
                        if ($o->{$lc} !== $r->{$nc}) {
                            $diffs[$nc] = ($diffs[$nc] ?? 0) + 1;
                        }
                    }
                }
            });

        return [$missing, $diffs];
    }

    private function checkLogins(): bool
    {
        $ok = true;
        $n = 0;
        $bad = [];
        $badHash = 0;
        $this->legacy->table('users')->orderBy('id')->chunk($this->chunk, function ($rows) use (&$n, &$bad, &$badHash) {
            $new = $this->new->table('users')->whereIn('id', $rows->pluck('id'))->get()->keyBy('id');
            foreach ($rows as $o) {
                $n++;
                $u = $new[$o->id] ?? null;
                foreach (['user_name', 'password', 'api_token', 'device_token', 'is_active', 'user_role', 'deleted_at'] as $c) {
                    if (! $u || $u->{$c} !== $o->{$c}) {
                        $bad[$c] = ($bad[$c] ?? 0) + 1;
                    }
                }
                if ($o->password !== null && $o->password !== '' && Hash::info($o->password)['algoName'] !== 'bcrypt') {
                    $badHash++;
                }
            }
        });
        $ok &= $this->check('app login data (users)', ! $bad, $bad ? 'different: '.json_encode($bad) : "{$n} users: user_name, bcrypt hash, api_token, device_token, is_active, user_role identical byte-for-byte");

        // the login query (`users.user_name = ?`) must find the same user in both databases
        $lookupDiff = 0;
        $this->legacy->table('users')->select('id', 'user_name')->orderBy('id')->chunk($this->chunk, function ($rows) use (&$lookupDiff) {
            $names = $rows->pluck('user_name')->filter()->all();
            $old = $this->legacy->table('users')->whereIn('user_name', $names)->orderBy('id')->get(['id', 'user_name'])->groupBy('user_name');
            $new = $this->new->table('users')->whereIn('user_name', $names)->orderBy('id')->get(['id', 'user_name'])->groupBy('user_name');
            foreach ($names as $name) {
                if (($old[$name] ?? collect())->first()?->id !== ($new[$name] ?? collect())->first()?->id) {
                    $lookupDiff++;
                }
            }
        });
        $ok &= $this->check('app login lookup', $lookupDiff === 0, $lookupDiff ? "{$lookupDiff} user names resolve to a different user" : 'every user_name resolves to the same user id');
        $ok &= $this->check('password hash format', $badHash === 0, $badHash ? "{$badHash} non-bcrypt hashes copied as-is (same as today)" : 'all passwords are bcrypt (Hash::check works unchanged)');

        $emp = 0;
        foreach ($this->legacy->table('employee')->orderBy('id')->get(['id', 'password', 'device_token', 'username']) as $o) {
            $e = $this->new->table('employees')->where('id', $o->id)->first(['password', 'device_token', 'username']);
            if (! $e || $e->password !== $o->password || $e->device_token !== $o->device_token || $e->username !== $o->username) {
                $emp++;
            }
        }
        $ok &= $this->check('employee app fields', $emp === 0, $emp ? "{$emp} employees differ" : 'password (simple_password source), device_token, username identical');

        return (bool) $ok;
    }

    private function checkForeignKeys(): bool
    {
        $fks = $this->new->select("SELECT k.TABLE_NAME t, k.COLUMN_NAME c, k.REFERENCED_TABLE_NAME rt, k.REFERENCED_COLUMN_NAME rc
            FROM information_schema.KEY_COLUMN_USAGE k WHERE k.TABLE_SCHEMA = DATABASE() AND k.REFERENCED_TABLE_NAME IS NOT NULL ORDER BY 1, 2");
        $bad = [];
        foreach ($fks as $f) {
            $n = $this->new->selectOne("SELECT COUNT(*) n FROM `{$f->t}` x LEFT JOIN `{$f->rt}` p ON p.`{$f->rc}` = x.`{$f->c}` WHERE x.`{$f->c}` IS NOT NULL AND p.`{$f->rc}` IS NULL")->n;
            if ((int) $n) {
                $bad[] = "{$f->t}.{$f->c} -> {$f->rt}: {$n}";
            }
        }

        return $this->check('foreign keys', ! $bad, $bad ? implode('; ', $bad) : count($fks).' foreign keys, 0 orphans');
    }

    private function checkUniques(): bool
    {
        $idx = $this->new->select("SELECT TABLE_NAME t, INDEX_NAME i, GROUP_CONCAT(CONCAT('`', COLUMN_NAME, '`') ORDER BY SEQ_IN_INDEX) cols
            FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND NON_UNIQUE = 0 AND INDEX_NAME <> 'PRIMARY' GROUP BY 1, 2 ORDER BY 1, 2");
        $bad = [];
        foreach ($idx as $u) {
            $notNull = implode(' AND ', array_map(fn ($c) => "{$c} IS NOT NULL", explode(',', $u->cols)));
            $n = $this->new->selectOne("SELECT COUNT(*) n FROM (SELECT 1 FROM `{$u->t}` WHERE {$notNull} GROUP BY {$u->cols} HAVING COUNT(*) > 1) d")->n;
            if ((int) $n) {
                $bad[] = "{$u->t}.{$u->i}: {$n}";
            }
        }

        return $this->check('unique keys', ! $bad, $bad ? implode('; ', $bad) : count($idx).' unique keys, 0 duplicates');
    }

    private function checkAutoIncrement(): bool
    {
        $actual = [];
        foreach ($this->new->select('SELECT TABLE_NAME t, AUTO_INCREMENT ai FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()') as $r) {
            $actual[$r->t] = (int) $r->ai;
        }
        $bad = [];
        foreach ($this->report->autoIncrement as $t => $a) {
            if (($actual[$t] ?? 0) < $a['value']) {
                $bad[] = "{$t}: {$actual[$t]} < {$a['value']}";
            }
        }

        return $this->check('AUTO_INCREMENT', ! $bad, $bad ? implode('; ', $bad) : count($this->report->autoIncrement).' tables continue after the old ids');
    }

    private function check(string $name, bool $pass, string $detail): bool
    {
        $this->report->verification[] = ['check' => $name, 'ok' => $pass, 'detail' => $detail];

        return $pass;
    }
}
