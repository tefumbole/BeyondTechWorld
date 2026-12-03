<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;

/**
 * The MAI host reads and writes its own database.
 * Beyond's host keeps the original connection, including on a reused PHP worker.
 */
class MaiDatabase
{
    public static function separated()
    {
        $flag = config('database.mai_separate');

        return $flag === true || $flag === 1 || $flag === '1' || $flag === 'true';
    }

    public static function selectHost($host)
    {
        $beyond = (string) config('database.beyond_connection', 'mysql');
        if ($beyond === '') {
            $beyond = 'mysql';
        }
        if (! self::separated()) {
            self::useConnection($beyond);

            return;
        }
        $host = strtolower((string) preg_replace('/:\d+$/', '', (string) $host));
        self::useConnection($host === strtolower(MaiHost::name()) ? 'mai' : $beyond);
    }

    public static function useMai()
    {
        self::useConnection('mai');
    }

    public static function cron()
    {
        return getenv('MAI_CRON') === '1';
    }

    /**
     * Rows copied from Beyond keep their ids.
     * A MAI scheduled send skips those ids so the same letter is not sent twice.
     */
    public static function afterCopy($query)
    {
        if (DB::getDefaultConnection() !== 'mai') {
            return $query;
        }
        $table = $query->getModel()->getTable();
        $max = self::copiedMaxId($table);
        if ($max === null) {
            return $query;
        }

        return $query->where($table.'.id', '>', $max);
    }

    public static function copiedMaxId($table)
    {
        $path = storage_path('app/mai-clone-cutoff.json');
        if (! is_file($path)) {
            return null;
        }
        $decoded = json_decode((string) file_get_contents($path), true);
        if (! is_array($decoded) || ! array_key_exists($table, $decoded)) {
            return null;
        }

        return (int) $decoded[$table];
    }

    protected static function useConnection($name)
    {
        config(['database.default' => $name]);
        DB::setDefaultConnection($name);
    }
}
