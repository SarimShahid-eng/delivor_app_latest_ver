<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: loads the converted rows straight into
| the NEW database, running the very same SQL statements the file writer
| would write (same SqlBuilder).
*/

namespace App\Migration\Legacy\Writers;

use Illuminate\Database\Connection;

final class DatabaseWriter implements Writer
{
    private SqlBuilder $sql;

    public function __construct(private Connection $db)
    {
        $this->sql = new SqlBuilder($db->getPdo());
    }

    public function begin(array $meta): void
    {
        $this->db->unprepared("SET NAMES utf8mb4; SET SESSION sql_mode = 'NO_AUTO_VALUE_ON_ZERO,NO_ENGINE_SUBSTITUTION'; SET FOREIGN_KEY_CHECKS = 0; SET UNIQUE_CHECKS = 0;");
        $this->db->getPdo()->beginTransaction();
    }

    public function insert(string $table, array $rows): void
    {
        foreach ($this->sql->inserts($table, $rows) as $statement) {
            $this->db->getPdo()->exec($statement);
        }
    }

    public function commit(): void
    {
        $this->db->getPdo()->commit();
    }

    public function after(array $statements): void
    {
        foreach ($statements as $s) {
            $this->db->getPdo()->exec($s);
        }
    }

    public function finish(array $meta): void
    {
        $this->db->unprepared('SET FOREIGN_KEY_CHECKS = 1; SET UNIQUE_CHECKS = 1;');
    }

    public function name(): string
    {
        return 'database';
    }
}
