<?php
/* Everything is fine 
   * Machine proceeds to burst in flames by crappy code * 
   > At least i'm happy with my poorly designed query builder */
class QueryBuilder {
    public function __construct(
      public array $select = [],

      public array $where = [],
      public ?Closure $whereCb = null,

      public array $values = [],
      public ?Closure $valuesCb = null,

      public array $from = [],

      public ?string $table = null,
      public ?string $update = null,
      public ?string $insert = null,

      public ?string $limit = null,
      public ?string $offset = null,


      // This is going to grow poorly.
      // but for now it's enought
      public ?bool $onInsertOrUpdate = false,
    ) {}

    public function sanitize(string $s): string
    {
        // TODO: define method: $this->sanitize@QueryBuilder
        return $s;
    }

    public function select(string ...$args): self
    {
        foreach ($args as $arg) $this->select[] = $this->sanitize($arg);
        return $this;
    }

    public function from(string ...$tables): self
    {
        foreach ($tables as $table) $this->from[] = $this->sanitize($table);
        return $this;
    }

    public function insertOrUpdate(string $table, array $values): self
    {
        $this->onInsertOrUpdate = true;
        $this->table = $table;
        $this->values = $values;
        return $this;
    }

    public function where(array | string $wheres, ?Closure $bindCb = null): self
    {
        if (is_string($wheres)) {
            $this->where[] = $wheres;
        }
        else {
            foreach ($wheres as $where) $this->where[] = $where;
        }
 
        if ($bindCb) $this->whereCb = $bindCb;
        return $this;
    }

    public function limit(string $l): self {
        $this->limit = $l;
        return $this;
    }

    public function offset(string $o): self {
        $this->offset = $o;
        return $this;
    }

    public function insert(string $table): self {
        $this->insert = $table;
        return $this;
    }

    /* Certain functionalities like INSERT OR UPDATE need to be compiled
     * in order to generate the desired query based on the result of other */
    public function compile() {
        $operation = null;

        if ($this->onInsertOrUpdate) {
            $subQb = new QueryBuilder()
                ->select('1')
                ->from($this->table);
            $subQb->where = $this->where;
            Log::Debug(' > generated sub-query: ', $subQb->sql());

            $stmt = ($this->whereCb)($subQb);

            $result = $stmt->execute()->fetchArray();
            Log::Debug(' > > ', $stmt->getSQL());
            $operation = $result ? 'update' : 'insert';
        }

        Log::Debug(' > > > ', $operation);

        if ($operation == 'insert') {
            $this->insert = $this->table;
            return;
        }

        if ($operation == 'update') {
            $this->update = $this->table;
            return;
        }

        throw new Exception('Unknown operation: ' . $operation . ' at $qb->compile');
    }

    public function sql(): string
    {
        if ($this->insert) {
            $lines = [
              'INSERT INTO',
              $this->insert,
              '(', implode(',', array_keys($this->values)), ')',
              'VALUES',
              '(', implode(',', array_values($this->values)), ')',
            ];
        }

        if ($this->update) {
            $lines = [
              'UPDATE',
              $this->update,
              'SET',
            ];
            $attributesUpdates = [];
            foreach ($this->values as $key => $value) {
                $attributesUpdates[] = "$key = $value";
            }
            $lines[] = implode(', ' , $attributesUpdates);
        }

        if ($this->select) {
            $lines = [
              'SELECT',
              implode(',', $this->select)
            ];

            if (count($this->from)) {
                $lines[] = 'FROM';
                $lines[] = implode(', ', $this->from);
            }
        }

        if (($this->select || $this->update) && count($this->where)) {
            $lines[] = 'WHERE';
            $lines[] = implode(' AND ', $this->where);
        }

        if (!is_null($this->limit)) $lines[] = "LIMIT " . $this->limit;
        if (!is_null($this->offset)) $lines[] = "OFFSET " . $this->offset;

        return implode(' ', $lines);
    }
}

