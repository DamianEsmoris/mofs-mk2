<?php
require_once "repository.inc.php";

class User
{
    public ?int $id = null;
    public string $name;
    public string $secret; // base32, shared with the authenticator app
}

class UserRepository extends Repository
{
    const MAX_ATTEMPTS = 5;
    const LOCK_SECONDS = 15 * 60;

    protected function parseUser(array | bool $res): ?User
    {
        if (!$res) return null;
        $user = new User();
        $user->id = $res['id'];
        $user->name = $res['name'];
        $user->secret = $res['secret'];
        return $user;
    }

    public function getById(int $id): ?User
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('user')
            ->where('id = ?');

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $id, SQLITE3_INTEGER);
        return $this->parseUser($stmt->execute()->fetchArray());
    }

    public function getAll(): array
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('user');

        return $this->fetchAll($this->db->query($qb->sql()), [$this, 'parseUser']);
    }

    /* Matches by name: registering again replaces the secret (e.g. new phone) */
    public function save(User $user): void
    {
        $bindWhere = function(QueryBuilder $qb) use ($user) {
            $stmt = $this->db->prepare($qb->sql());
            $stmt->bindValue(':name', $user->name, SQLITE3_TEXT);
            return $stmt;
        };

        $qb = new QueryBuilder()
            ->insertOrUpdate(
                table: 'user',
                values: [
                  'name' => ':name',
                  'secret' => ':secret',
                  'last_step' => '0',
                  'attempts' => '0',
                ]
            )
            ->where('name = :name', $bindWhere);

        $qb->compile();
        $stmt = $bindWhere($qb);
        $stmt->bindValue(':secret', $user->secret, SQLITE3_TEXT);
        if (!$stmt->execute()) throw new Exception('Unable to save the user');
    }

    /* Counts a login attempt before checking its code. False if there were too many.
     * It's a single UPDATE so simultaneous requests can't skip the limit */
    public function addAttempt(User $user): bool
    {
        $qb = new QueryBuilder(
            update: 'user',
            values: [
              'attempts' => 'CASE WHEN last_attempt < :unlock THEN 1 ELSE attempts + 1 END',
              'last_attempt' => ':now',
            ]
        )->where(['id = :id', '(attempts < :max OR last_attempt < :unlock)']);

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(':id', $user->id, SQLITE3_INTEGER);
        $stmt->bindValue(':max', self::MAX_ATTEMPTS, SQLITE3_INTEGER);
        $stmt->bindValue(':now', time(), SQLITE3_INTEGER);
        $stmt->bindValue(':unlock', time() - self::LOCK_SECONDS, SQLITE3_INTEGER);
        return $stmt->execute() && $this->db->changes() === 1;
    }

    /* Marks a code as used. False if it, or a newer one, was already used */
    public function useCode(User $user, int $step): bool
    {
        $qb = new QueryBuilder(
            update: 'user',
            values: ['last_step' => ':step', 'attempts' => '0']
        )->where(['id = :id', 'last_step < :step']);

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(':id', $user->id, SQLITE3_INTEGER);
        $stmt->bindValue(':step', $step, SQLITE3_INTEGER);
        return $stmt->execute() && $this->db->changes() === 1;
    }
}
