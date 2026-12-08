<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3 test: converts the small legacy fixture
| (tests/Fixtures/legacy_fixture.sql) with the real commands and checks row
| counts, money totals, kept ids, the documented changes, and that a migrated
| app user can still log in with the same credentials and the same tokens.
|
| Needs a MySQL/MariaDB server where the test may create three scratch
| databases (delivor_test_legacy / _new / _file):
|   LEGACY_TEST_DB_HOST, LEGACY_TEST_DB_PORT, LEGACY_TEST_DB_USERNAME, LEGACY_TEST_DB_PASSWORD
| (defaults 127.0.0.1 / 3306 / root / empty). Skipped when no server is reachable.
|
| Run:  vendor/bin/phpunit --filter LegacyConversionTest
*/

namespace Tests\Feature;

use App\Migration\Legacy\Support\LegacyConnection;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class LegacyConversionTest extends TestCase
{
    private const LEGACY = 'delivor_test_legacy';

    private const NEW = 'delivor_test_new';

    private const FILE = 'delivor_test_file';

    private string $out;

    protected function setUp(): void
    {
        parent::setUp();

        $server = [
            'driver' => 'mysql',
            'host' => env('LEGACY_TEST_DB_HOST', '127.0.0.1'),
            'port' => env('LEGACY_TEST_DB_PORT', '3306'),
            'username' => env('LEGACY_TEST_DB_USERNAME', 'root'),
            'password' => env('LEGACY_TEST_DB_PASSWORD', ''),
            'charset' => 'utf8mb4', 'collation' => 'utf8mb4_unicode_ci', 'prefix' => '', 'strict' => false,
            'options' => [\PDO::ATTR_STRINGIFY_FETCHES => true, \PDO::ATTR_EMULATE_PREPARES => true],
        ];
        config(['database.connections.test_server' => $server + ['database' => null]]);
        try {
            DB::connection('test_server')->getPdo();
        } catch (\Throwable $e) {
            $this->markTestSkipped('No MySQL server for the conversion test: '.$e->getMessage());
        }
        foreach ([self::LEGACY, self::NEW, self::FILE] as $db) {
            DB::connection('test_server')->statement("DROP DATABASE IF EXISTS `{$db}`");
            DB::connection('test_server')->statement("CREATE DATABASE `{$db}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
        }

        config([
            'database.connections.legacy' => $server + ['database' => self::LEGACY],
            'database.connections.mysql' => $server + ['database' => self::NEW],
            'database.connections.filecheck' => $server + ['database' => self::FILE],
            'database.default' => 'mysql',
        ]);
        DB::purge('legacy');
        DB::purge('mysql');
        LegacyConnection::reset();

        // load the fixture through a WRITABLE connection to the legacy scratch DB
        config(['database.connections.fixture_loader' => $server + ['database' => self::LEGACY]]);
        $this->runSqlFile('fixture_loader', base_path('tests/Fixtures/legacy_fixture.sql'));

        $this->out = sys_get_temp_dir().'/legacy-test-'.getmypid();
        @mkdir($this->out, 0775, true);
    }

    public function test_conversion_keeps_data_ids_and_logins(): void
    {
        $exit = Artisan::call('legacy:import', ['--fresh' => true, '--force' => true, '--output' => $this->out]);
        $console = Artisan::output();
        $this->assertSame(0, $exit, $console);
        $this->assertStringContainsString('RESULT: PASS', $console);
        $new = DB::connection('mysql');

        // row counts (the orphan company_task row 61 is archived, not lost)
        $this->assertSame(3, $new->table('users')->count());
        $this->assertSame(2, $new->table('customers')->count());
        $this->assertSame(1, $new->table('employees')->count());
        $this->assertSame(3, $new->table('products')->count());
        $this->assertSame(2, $new->table('orders')->count());
        $this->assertSame(3, $new->table('order_items')->count());
        $this->assertSame(1, $new->table('task_targets')->count());
        $this->assertSame(1, $new->table('legacy_archived_rows')->where('source_table', 'company_task')->where('source_id', 61)->count());
        $this->assertSame(2, $new->table('policy_items')->where('policy_id', 6)->count());

        // ids kept
        $this->assertEquals([1, 2, 7], $new->table('users')->orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->all());
        $this->assertEquals([100, 101, 102], $new->table('products')->orderBy('id')->pluck('id')->map(fn ($v) => (int) $v)->all());
        $this->assertSame('10', (string) $new->table('orders')->where('id', 30)->value('customer_id'));

        // money totals: same text, same sums
        $this->assertSame('1322.25', (string) $new->table('orders')->where('id', 30)->value('total_amount'));
        $this->assertSame('2223.25', (string) $new->table('orders')->selectRaw('SUM(total_amount) s')->value('s'));
        $this->assertSame('2223.50', (string) $new->table('order_items')->selectRaw('SUM(subtotal) s')->value('s'));
        $this->assertSame('450.50', (string) $new->table('products')->where('id', 100)->value('unit_price'));

        // documented changes
        $this->assertNull($new->table('orders')->where('id', 30)->value('employee_id'));             // self-order 0 -> NULL
        $this->assertSame('2026-10-01', $new->table('tasks')->where('id', 50)->value('period'));      // '10-2026' -> period
        $this->assertNull($new->table('tasks')->where('id', 50)->value('group_id'));                  // 0 -> NULL
        $this->assertSame('1', (string) $new->table('companies')->where('id', 999)->value('is_placeholder'));
        $this->assertNotNull($new->table('companies')->where('id', 999)->value('deleted_at'));
        $this->assertGreaterThanOrEqual(1462, $this->autoIncrement($new, 'tasks'));                  // archived row references task 1461

        // admin rights -> admin_permissions (8 keys were 1)
        $this->assertSame(8, $new->table('admin_permissions')->where('admin_id', 2)->count());

        // ---- app login: same credentials, same tokens, byte-for-byte -------------------------
        $user = $new->table('users')->where('user_name', 'cust001')->first();
        $this->assertNotNull($user);
        $this->assertTrue(Hash::check('secret123', $user->password), 'customer password still verifies');
        $this->assertFalse(Hash::check('wrong', $user->password));
        $this->assertSame('1', (string) $user->is_active);
        $this->assertSame('dTok-cust-001', $user->device_token);

        $inactive = $new->table('users')->where('user_name', 'cust002')->first();
        $this->assertSame('0', (string) $inactive->is_active);                 // still refused exactly like today
        $this->assertSame('api-token-xyz ', $inactive->api_token);            // trailing space kept: no trimming

        $emp = $new->table('users')->where('user_name', 'emp058')->first();
        $this->assertTrue(Hash::check('emp-pass-9', $emp->password));
        $this->assertSame('fcm:APA91b-employee-ü-token', $emp->device_token);  // multibyte kept
        $this->assertSame('', (string) $new->table('employees')->where('id', 5)->value('password'));

        // identical bcrypt hash and tokens, old vs new, for every user
        $old = DB::connection('fixture_loader')->table('users')->orderBy('id')->get(['id', 'user_name', 'password', 'api_token', 'device_token', 'is_active']);
        $now = $new->table('users')->orderBy('id')->get(['id', 'user_name', 'password', 'api_token', 'device_token', 'is_active']);
        $this->assertEquals($old->map(fn ($r) => (array) $r)->all(), $now->map(fn ($r) => (array) $r)->all());

        // report written
        $this->assertFileExists($this->out.'/migration_report.md');
    }

    public function test_sql_file_gives_the_same_database(): void
    {
        $this->assertSame(0, Artisan::call('legacy:import', ['--fresh' => true, '--force' => true, '--output' => $this->out]));
        $this->assertSame(0, Artisan::call('legacy:export-sql', ['--with-schema' => true, '--output' => $this->out.'/export.sql']));
        $this->runSqlFile('filecheck', $this->out.'/export.sql');

        foreach (['users', 'customers', 'employees', 'products', 'orders', 'order_items', 'companies', 'tasks', 'task_targets', 'admin_permissions', 'policy_items'] as $t) {
            $a = DB::connection('mysql')->table($t)->get()->map(fn ($r) => (array) $r)->sortBy(fn ($r) => json_encode($r))->values()->all();
            $b = DB::connection('filecheck')->table($t)->get()->map(fn ($r) => (array) $r)->sortBy(fn ($r) => json_encode($r))->values()->all();
            $this->assertSame($a, $b, "table {$t} differs between legacy:import and the .sql file");
        }
    }

    public function test_dry_run_writes_nothing(): void
    {
        $this->assertSame(0, Artisan::call('legacy:import', ['--dry-run' => true, '--output' => $this->out]));
        $this->assertSame([], DB::connection('mysql')->select('SHOW TABLES'));
        $this->assertFileExists($this->out.'/migration_report.md');
    }

    public function test_tables_option_converts_only_the_chosen_tables(): void
    {
        $this->assertSame(0, Artisan::call('legacy:export-sql', ['--dry-run' => true, '--tables' => 'orders,order_details', '--output' => $this->out]));
        $report = file_get_contents($this->out.'/migration_report.md');
        $this->assertStringContainsString('| `orders` | `orders` | 2 | 2 |', $report);
        $this->assertStringNotContainsString('| `users` | `users` |', $report);   // parents are read, not reported
    }

    public function test_old_database_cannot_be_written(): void
    {
        $this->expectException(\Throwable::class);
        LegacyConnection::get()->table('users')->where('id', 1)->update(['is_active' => 0]);
    }

    public function test_refuses_to_use_the_old_database_as_target(): void
    {
        config(['database.connections.mysql.database' => self::LEGACY]);
        DB::purge('mysql');
        $this->assertSame(1, Artisan::call('legacy:import', ['--fresh' => true, '--force' => true, '--output' => $this->out]));
        $this->assertStringContainsString('STOPPED', Artisan::output());
        $this->assertSame(3, DB::connection('fixture_loader')->table('users')->count());
    }

    private function runSqlFile(string $connection, string $path): void
    {
        $sql = preg_replace('/^\s*--.*$/m', '', file_get_contents($path));
        foreach (preg_split('/;\s*\n/', $sql) as $stmt) {
            if (trim($stmt) !== '') {
                DB::connection($connection)->unprepared($stmt);
            }
        }
    }

    private function autoIncrement($c, string $table): int
    {
        try {
            $c->statement('SET SESSION information_schema_stats_expiry = 0');   // MySQL 8: fresh AUTO_INCREMENT values
        } catch (\Throwable) {
            // MariaDB: no such variable, values are always fresh
        }

        return (int) $c->selectOne('SELECT AUTO_INCREMENT a FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table])->a;
    }
}
