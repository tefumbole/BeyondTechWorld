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
        if ($max !== null && $max > 0) {
            return $query->where($table.'.id', '>', $max);
        }
        $at = self::copiedAt();
        if ($at !== null && $at !== '') {
            return $query->where($table.'.created_at', '>', $at);
        }

        return $query;
    }

    public static function copiedMaxId($table)
    {
        $decoded = self::cutoff();
        if (! is_array($decoded) || ! array_key_exists($table, $decoded) || ! is_numeric($decoded[$table])) {
            return null;
        }

        return (int) $decoded[$table];
    }

    public static function copiedAt()
    {
        $decoded = self::cutoff();
        if (! is_array($decoded) || empty($decoded['copied_at'])) {
            return null;
        }

        return (string) $decoded['copied_at'];
    }

    protected static function cutoff()
    {
        $path = storage_path('app/mai-clone-cutoff.json');
        if (! is_file($path)) {
            return null;
        }
        $decoded = json_decode((string) file_get_contents($path), true);

        return is_array($decoded) ? $decoded : null;
    }

    protected static function useConnection($name)
    {
        config(['database.default' => $name]);
        DB::setDefaultConnection($name);
    }
}
