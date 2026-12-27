<?php
require_once "repository.inc.php";

class Tag
{
    public ?int $id = null;
    public string $description;
    public ?DateTimeImmutable $disabled_at = null;
}

class TagRepository extends Repository
{
    protected function parseTag(array | bool $res): ?Tag
    {
        if (!$res) return null;
        $tag = new Tag();
        $tag->id = $res['id'];
        $tag->description = $res['description'];
        $tag->disabled_at = $res['disabled_at'] ? new DateTimeImmutable($res['disabled_at']) : null;
        return $tag;
    }

    public function getAll(bool $showDisabled = false): array
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('tag');
        if (!$showDisabled) $qb->where('disabled_at IS NULL');

        return $this->fetchAll($this->db->query($qb->sql()), [$this, 'parseTag']);
    }

    /* If the name already exists, even disabled, that tag is used again */
    public function create(string $description): void
    {
        $this->transaction(function() use ($description) {
            $qb = new QueryBuilder(update: 'tag', values: ['disabled_at' => 'NULL'])->where('description = ? COLLATE NOCASE');
            $stmt = $this->db->prepare($qb->sql());
            $stmt->bindValue(1, $description, SQLITE3_TEXT);
            $stmt->execute();
            if ($this->db->changes() > 0) return;

            $qb = new QueryBuilder(insert: 'tag', values: ['description' => '?']);
            $stmt = $this->db->prepare($qb->sql());
            $stmt->bindValue(1, $description, SQLITE3_TEXT);
            $stmt->execute();
        });
    }

    /* What already has the tag keeps it */
    public function disable(int $id): void
    {
        $qb = new QueryBuilder(update: 'tag', values: ['disabled_at' => 'CURRENT_TIMESTAMP'])->where('id = ?');
        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $id, SQLITE3_INTEGER);
        $stmt->execute();
    }
}
