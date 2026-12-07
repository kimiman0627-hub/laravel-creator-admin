<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/** DB 종류(MySQL / PostgreSQL / SQLite)별로 다른 SQL 표현식 */
class Sql
{
    /** 날짜 컬럼을 'YYYY-MM' 문자열로 */
    public static function yearMonth(string $column): string
    {
        return match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => "DATE_FORMAT({$column}, '%Y-%m')",
            'pgsql' => "to_char({$column}, 'YYYY-MM')",
            default => "strftime('%Y-%m', {$column})",
        };
    }
}
