<?php

/*
| GRK AFRIDI — 2026-12-07 — Phase 3: builds multi-row INSERT statements.
| Shared by the SQL-file writer and the database writer, so both produce the
| very same SQL. Values are escaped with PDO::quote (driver-safe, binary safe).
*/

namespace App\Migration\Legacy\Writers;

use PDO;

final class SqlBuilder
{
    /** keep each statement well below a conservative max_allowed_packet (16 MB) */
    private const MAX_STATEMENT_BYTES = 4 * 1024 * 1024;

    public function __construct(private PDO $pdo)
    {
    }

    /** @return \Generator<string> one or more INSERT statements */
    public function inserts(string $table, array $rows): \Generator
    {
        if (! $rows) {
            return;
        }
        $columns = array_keys($rows[0]);
        $head = 'INSERT INTO `'.$table.'` (`'.implode('`, `', $columns).'`) VALUES';

        $values = [];
        $bytes = strlen($head);
        foreach ($rows as $row) {
            $tuple = '('.implode(', ', array_map(fn ($v) => $this->value($v), array_values($row))).')';
            if ($values && $bytes + strlen($tuple) > self::MAX_STATEMENT_BYTES) {
                yield $head."\n".implode(",\n", $values).';';
                $values = [];
                $bytes = strlen($head);
            }
            $values[] = $tuple;
            $bytes += strlen($tuple) + 2;
        }
        yield $head."\n".implode(",\n", $values).';';
    }

    public function value(mixed $v): string
    {
        if ($v === null) {
            return 'NULL';
        }
        if ($v === \App\Migration\Legacy\Support\TargetSchema::SQL_DEFAULT) {
            return 'DEFAULT';
        }
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        if (is_int($v)) {
            return (string) $v;
        }

        // strings (the legacy connection returns every value as its exact text) and floats
        return $this->pdo->quote((string) $v);
    }
}
