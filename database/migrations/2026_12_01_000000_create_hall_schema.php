<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Builds the whole hall-management schema from the commented SQL files in
 * database/sql/, so the SQL shown in the report is exactly what runs.
 */
return new class extends Migration
{
    private const FILES = ['01_tables.sql', '02_routines.sql', '03_triggers.sql', '04_views.sql'];

    public function up(): void
    {
        foreach (self::FILES as $file) {
            $this->runSqlFile($file);
        }
    }

    public function down(): void
    {
        $this->runSqlFile('99_drop_all.sql');
    }

    /**
     * Runs a .sql file one statement at a time, honouring `DELIMITER` lines
     * like the mysql CLI and HeidiSQL do. One statement per call means a
     * failing statement throws instead of being silently skipped.
     * Rule for the .sql files: a statement ends at a line that ends with the
     * current delimiter (no trailing comment on that line).
     */
    private function runSqlFile(string $file): void
    {
        $delimiter = ';';
        $buffer = '';

        foreach (file(database_path("sql/{$file}")) as $line) {
            if (preg_match('/^\s*DELIMITER\s+(\S+)/i', $line, $m)) {
                $delimiter = $m[1];
                continue;
            }

            $buffer .= $line;
            $trimmed = rtrim($line);

            if (str_starts_with(ltrim($line), '--') || ! str_ends_with($trimmed, $delimiter)) {
                continue;
            }

            $sql = trim(substr(rtrim($buffer), 0, -strlen($delimiter)));
            $buffer = '';

            // skip chunks that hold only comments
            if (trim(preg_replace('/^\s*--.*$/m', '', $sql)) !== '') {
                DB::unprepared($sql);
            }
        }

        if (trim(preg_replace('/^\s*--.*$/m', '', $buffer)) !== '') {
            throw new RuntimeException("{$file}: last statement has no closing '{$delimiter}'");
        }
    }
};
