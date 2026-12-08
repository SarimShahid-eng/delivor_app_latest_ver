<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: opens the legacy database READ-ONLY.
*/

namespace App\Migration\Legacy\Support;

use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class LegacyConnection
{
    private static ?Connection $connection = null;

    public static function get(): Connection
    {
        if (self::$connection) {
            return self::$connection;
        }

        $c = DB::connection('legacy');

        // 1) the server refuses any write in this session
        $c->unprepared('SET SESSION TRANSACTION READ ONLY');
        // 2) fresh AUTO_INCREMENT values from information_schema (MySQL 8 caches them)
        try {
            $c->unprepared('SET SESSION information_schema_stats_expiry = 0');
        } catch (\Throwable $e) {
            // MariaDB / MySQL 5.7 have no such variable — their values are live anyway
        }

        // 3) the tool itself refuses anything that is not a read
        $c->beforeExecuting(function (string $query) {
            $q = ltrim($query);
            if (! preg_match('/^(select|show|set\s+session|\(select|with\s)/i', $q)) {
                throw new RuntimeException('Refusing to run a write statement on the legacy database: '.substr($q, 0, 80));
            }
        });

        return self::$connection = $c;
    }

    public static function reset(): void
    {
        self::$connection = null;
    }
}
