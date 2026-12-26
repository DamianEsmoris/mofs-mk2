<?php
require_once "repository.inc.php";

class Account
{
    public ?int $id = null;
    public ?DateTimeImmutable $disabled_at = null;
    public string $description;
}

class AccountRepository extends Repository
{
    protected function parseAccount(array | bool $res): ?Account
    {
        if (!$res) return null;
        $acc = new Account();
        $acc->id = $res['id'];
        $acc->description = $res['description'];
        if ($res['disabled_at']) {
            // createFromFormat returns false (doesn't throw) on an invalid date
            $dateParsed = DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $res['disabled_at']);
            if ($dateParsed) {
                $acc->disabled_at = $dateParsed;
            } else {
                Log::Warning("Unable to parse Account (id =", $acc->id, ") `disabled_at`. Parsed as null as fallback");
            }
        }
        return $acc;
    }

    public function getById(int $id): ?Account
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('account')
            ->where('id = ?');

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $id, SQLITE3_INTEGER);
        $acc = $this->parseAccount($stmt->execute()->fetchArray());
        return $acc;
    }

    public function getByDescription(string $description): ?Account
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('account')
            ->where('description LIKE ?')
            ->limit(1);

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, '%' . $description . '%', SQLITE3_TEXT);
        $acc = $this->parseAccount($stmt->execute()->fetchArray());
        return $acc;
    }

    /* Full name match, ignoring case (getByDescription matches partially) */
    public function getByExactDescription(string $description): ?Account
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('account')
            ->where('description = ? COLLATE NOCASE')
            ->limit(1);

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $description, SQLITE3_TEXT);
        return $this->parseAccount($stmt->execute()->fetchArray());
    }

    public function getAll(bool $include_disabled = false, int $page = 0, int $pageSize = -1): array
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('account');

        if (!$include_disabled) $qb->where('disabled_at IS NULL');

        $res = $this->paginate($qb, $page, $pageSize);
        $accs = $this->fetchAll($res, [$this, 'parseAccount']);
        return $accs;
    }

    /* Returns [account id => cents]: what entered minus what left until $date.
     * A prorated movement counts whole from its own date */
    public function getBalances(DateTimeImmutable $date): array
    {
        $sum = fn($column) => "(SELECT TOTAL(ROUND(value * 100)) FROM movement WHERE $column = account.id AND date <= :date)";
        $qb = new QueryBuilder()
            ->select('id', $sum('target_account_id') . ' - ' . $sum('source_account_id') . ' AS balance')
            ->from('account');

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(':date', $date->format('Y-m-d'), SQLITE3_TEXT);
        $rows = $this->fetchAll($stmt->execute(), fn($row) => $row);
        return array_map(intval(...), array_column($rows, 'balance', 'id'));
    }

    /* Objects are passed by handle, so setting $acc->id is visible to the caller */
    public function save(Account $acc): void
    {
        // Match on a single unique column, so an update can never touch two rows
        $where = is_null($acc->id)
            ? 'description = :description COLLATE NOCASE'
            : 'id = :id';

        $bindWhere = function(QueryBuilder $qb) use ($acc) {
            $stmt = $this->db->prepare($qb->sql());
            if (is_null($acc->id)) {
                $stmt->bindValue(':description', $acc->description, SQLITE3_TEXT);
            } else {
                $stmt->bindValue(':id', $acc->id, SQLITE3_INTEGER);
            }
            return $stmt;
        };

        $qb = new QueryBuilder()
            ->insertOrUpdate(
                table: 'account',
                values: [
                  'description' => ':description',
                  'disabled_at' => ':disabled_at',
                ]
            )
            ->where($where, $bindWhere);

        $qb->compile();
        $stmt = $bindWhere($qb);
        $stmt->bindValue(':description', $acc->description, SQLITE3_TEXT);
        $stmt->bindValue(
            ':disabled_at',
            $acc->disabled_at?->format('Y-m-d H:i:s'),
            is_null($acc->disabled_at) ? SQLITE3_NULL : SQLITE3_TEXT
        );
        if (!$stmt->execute()) return;

        if ($qb->insert) {
            $acc->id = $this->db->lastInsertRowID();
        } elseif (is_null($acc->id)) {
            $stmt = $this->db->prepare('SELECT id FROM account WHERE ' . $where);
            $stmt->bindValue(':description', $acc->description, SQLITE3_TEXT);
            $acc->id = $stmt->execute()->fetchArray()['id'];
        }
    }
}
