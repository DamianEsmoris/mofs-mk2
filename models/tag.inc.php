<?php
require_once "repository.inc.php";

class Tag
{
    public ?int $id = null;
    public string $description;
}

class TagRepository extends Repository
{
    protected function parseTag(array | bool $res): ?Tag
    {
        if (!$res) return null;
        $tag = new Tag();
        $tag->id = $res['id'];
        $tag->description = $res['description'];
        return $tag;
    }

    public function getAll(): array
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('tag')
            ->where('disabled_at IS NULL');

        return $this->fetchAll($this->db->query($qb->sql()), [$this, 'parseTag']);
    }
}
