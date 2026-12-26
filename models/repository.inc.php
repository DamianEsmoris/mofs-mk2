<?php
require_once "helpers/qb.inc.php";

abstract class Repository
{
    protected SQLite3 $db;

    public function __construct()
    {
        $this->db = new SQLite3(DB_PATH);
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

    protected function fetchAll(SQLite3Result | false $res, callable $mapCb): array
    {
        if (!$res) return [];
        $acc = [];
        while ($row = $res->fetchArray()) $acc[] = $mapCb($row);
        return $acc;
    }
}
