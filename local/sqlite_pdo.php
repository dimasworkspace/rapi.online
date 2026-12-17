<?php
// KHUSUS TES LOKAL. Menerjemahkan SQL MySQL yang dipakai api/index.php ke SQLite
// supaya Rapi bisa dicoba tanpa memasang MySQL. Jangan diupload ke Hostinger.
class RapiSqlitePDO extends PDO
{
    public function __construct($dsn, $username = null, $password = null, $options = [])
    {
        parent::__construct($dsn, null, null, $options);
        parent::exec('PRAGMA foreign_keys = ON');
        parent::exec('PRAGMA busy_timeout = 5000');
        $has = parent::query("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'users'")->fetchColumn();
        if (!$has) {
            parent::exec(file_get_contents(__DIR__ . '/schema.sqlite.sql'));
        }
    }

    public static function translate(string $sql): string
    {
        $sql = preg_replace('/TIMESTAMPDIFF\(SECOND,\s*(\w+),\s*UTC_TIMESTAMP\(\)\)/i', "(CAST(strftime('%s','now') AS INTEGER) - CAST(strftime('%s', $1) AS INTEGER))", $sql);
        $sql = preg_replace('/DATE_ADD\(UTC_TIMESTAMP\(\),\s*INTERVAL\s+1\s+HOUR\)/i', "datetime('now','+1 hour')", $sql);
        $sql = preg_replace('/UTC_TIMESTAMP\(\)/i', "datetime('now')", $sql);
        $sql = preg_replace('/INSERT\s+IGNORE\s+INTO/i', 'INSERT OR IGNORE INTO', $sql);
        $sql = preg_replace('/\s+FOR\s+UPDATE\b/i', '', $sql);
        $sql = preg_replace('/ON\s+DUPLICATE\s+KEY\s+UPDATE/i', 'ON CONFLICT(user_id) DO UPDATE SET', $sql);
        $sql = preg_replace('/\bVALUES\((\w+)\)/i', 'excluded.$1', $sql);
        return $sql;
    }

    #[\ReturnTypeWillChange]
    public function prepare($query, $options = [])
    {
        return parent::prepare(self::translate($query), $options);
    }

    #[\ReturnTypeWillChange]
    public function exec($statement)
    {
        return parent::exec(self::translate($statement));
    }

    #[\ReturnTypeWillChange]
    public function query($query, $fetchMode = null, ...$args)
    {
        $query = self::translate($query);
        return $fetchMode === null ? parent::query($query) : parent::query($query, $fetchMode, ...$args);
    }
}
