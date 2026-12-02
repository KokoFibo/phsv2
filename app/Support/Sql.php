<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** Small SQL fragments that differ per database driver (MySQL/MariaDB in production, SQLite in tests). */
class Sql
{
    /** Year of a date column as an integer, e.g. 2026. */
    public static function year(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%Y', {$column}) AS INTEGER)",
            'pgsql' => "EXTRACT(YEAR FROM {$column})",
            default => "YEAR({$column})",
        };
    }

    /** Month (1-12) of a date column as an integer. */
    public static function month(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "CAST(strftime('%m', {$column}) AS INTEGER)",
            'pgsql' => "EXTRACT(MONTH FROM {$column})",
            default => "MONTH({$column})",
        };
    }

    /** "MM-DD" of a date column, used to match birthdays regardless of the year. */
    public static function monthDay(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'sqlite' => "strftime('%m-%d', {$column})",
            'pgsql' => "TO_CHAR({$column}, 'MM-DD')",
            default => "DATE_FORMAT({$column}, '%m-%d')",
        };
    }
}
