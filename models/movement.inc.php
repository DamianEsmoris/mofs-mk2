<?php
require_once "repository.inc.php";
require_once "account.inc.php";

enum Strategy: string
{
    case OneShot = 'one-shot';
    case Proation = 'proation';
    case DynamicProation = 'dynamic-proation';
}

class Movement
{
    public ?int $id = null;
    public ?Account $source = null;
    public ?Account $target = null;
    public ?float $value = null;
    public ?DateTimeImmutable $date = null;
    public Strategy $strategy = Strategy::OneShot;
    public ?string $description = null;
    public array $tagIds = [];

    // Money is added up in cents, floats lose some on the way
    public function cents(): int
    {
        return (int) round($this->value * 100);
    }
}

class MovementRepository extends Repository
{
    protected function parseMovement(array | bool $res): ?Movement
    {
        if (!$res) return null;
        $accRepo = new AccountRepository();
        $mov = new Movement();
        $mov->id = $res['id'];
        $mov->source = $accRepo->getById($res['source_account_id']);
        $mov->target = $accRepo->getById($res['target_account_id']);
        $mov->value = $res['value'];
        $mov->date = new DateTimeImmutable($res['date']);
        $mov->strategy = Strategy::from($res['strategy']);
        $mov->description = $res['description'];

        $qb = new QueryBuilder()
            ->select('tag_id')
            ->from('movement_tag')
            ->where('movement_id = ?');
        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $mov->id, SQLITE3_INTEGER);
        $mov->tagIds = $this->fetchAll($stmt->execute(), fn($row) => $row['tag_id']);
        return $mov;
    }

    public function getById(int $id): ?Movement
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('movement')
            ->where('id = ?');

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $id, SQLITE3_INTEGER);
        return $this->parseMovement($stmt->execute()->fetchArray());
    }

    /* Movements in or out of the account in the month of $date, in order of creation */
    public function getByMonth(Account $acc, DateTimeImmutable $date): array
    {
        // QueryBuilder has no orderBy, so it goes in the last condition
        $qb = new QueryBuilder()
            ->select('*')
            ->from('movement')
            ->where([
                'date LIKE :month',
                '(source_account_id = :account OR target_account_id = :account) ORDER BY id',
            ]);

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(':month', $date->format('Y-m-') . '%', SQLITE3_TEXT);
        $stmt->bindValue(':account', $acc->id, SQLITE3_INTEGER);
        return $this->fetchAll($stmt->execute(), [$this, 'parseMovement']);
    }

    /* Saves the movement and its tags, or nothing if something fails */
    public function save(Movement $mov): void
    {
        $values = [
            'source_account_id' => ':source',
            'target_account_id' => ':target',
            'value' => ':value',
            'date' => ':date',
            'strategy' => ':strategy',
            'description' => ':description',
        ];
        $qb = $mov->id
            ? new QueryBuilder(update: 'movement', values: $values)->where('id = :id')
            : new QueryBuilder(insert: 'movement', values: $values);

        $this->db->enableExceptions(true);
        $this->db->exec('BEGIN');
        try {
            $stmt = $this->db->prepare($qb->sql());
            if ($mov->id) $stmt->bindValue(':id', $mov->id, SQLITE3_INTEGER);
            $stmt->bindValue(':source', $mov->source->id, SQLITE3_INTEGER);
            $stmt->bindValue(':target', $mov->target->id, SQLITE3_INTEGER);
            $stmt->bindValue(':value', $mov->value, SQLITE3_FLOAT);
            $stmt->bindValue(':date', $mov->date->format('Y-m-d'), SQLITE3_TEXT);
            $stmt->bindValue(':strategy', $mov->strategy->value, SQLITE3_TEXT);
            $stmt->bindValue(':description', $mov->description, SQLITE3_TEXT);
            $stmt->execute();
            $id = $mov->id ?? $this->db->lastInsertRowID();

            $stmt = $this->db->prepare('DELETE FROM movement_tag WHERE movement_id = ?');
            $stmt->bindValue(1, $id, SQLITE3_INTEGER);
            $stmt->execute();

            $qb = new QueryBuilder(insert: 'movement_tag', values: ['movement_id' => ':movement', 'tag_id' => ':tag']);
            foreach ($mov->tagIds as $tagId) {
                $stmt = $this->db->prepare($qb->sql());
                $stmt->bindValue(':movement', $id, SQLITE3_INTEGER);
                $stmt->bindValue(':tag', $tagId, SQLITE3_INTEGER);
                $stmt->execute();
            }
            $this->db->exec('COMMIT');
        } catch (Exception $e) {
            $this->db->exec('ROLLBACK');
            throw $e;
        }
        $mov->id = $id;
    }
}
