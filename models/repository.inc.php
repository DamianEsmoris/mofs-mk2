<?php
require_once "helpers/qb.inc.php";

abstract class Repository
{
    protected SQLite3 $db;

    public function __construct()
    {
        $this->db = new SQLite3(DB_PATH);
        $this->db->busyTimeout(5000); // the cron and the web may write at the same time
    }

    public function __destruct()
    {
        $this->db->close();
    }

    protected function paginate(
        QueryBuilder $qb,
        int $page,
        int $pageSize,
        ?callable $bindCb = null
    ): SQLite3Result | false
    {
        $isPaginated = $pageSize !== -1;
        if ($isPaginated) {
            $qb->limit(':limit')
               ->offset(':offset');
        }
        $stmt = $this->db->prepare($qb->sql());
        if ($isPaginated) {
            $stmt->bindValue(':limit', $pageSize, SQLITE3_INTEGER);
            $stmt->bindValue(':offset', $page * $pageSize, SQLITE3_INTEGER);
        }
        if ($bindCb) $bindCb($stmt);
        return $stmt->execute();
    }

    /* Either everything inside $cb is saved, or nothing */
    protected function transaction(callable $cb): void
    {
        $this->db->enableExceptions(true);
        $this->db->exec('BEGIN IMMEDIATE');
        try {
            $cb();
            $this->db->exec('COMMIT');
        } catch (Throwable $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
    }

    protected function fetchAll(SQLite3Result | false $res, callable $mapCb): array
    {
        if (!$res) return [];
        $acc = [];
        while ($row = $res->fetchArray()) $acc[] = $mapCb($row);
        return $acc;
    }
}
