<?php
require_once "movement.inc.php";

/* A movement that repeats every month. It has no `date`, but one of the two `nth_*` */
class Template extends Movement
{
    public ?int $nth_day_month = null;
    public ?int $nth_business_day_month = null;
    public ?DateTimeImmutable $from = null;
    public ?DateTimeImmutable $until = null;

    /* Its date in the month of $month. If the month is too short, the last day that fits */
    public function dateIn(DateTimeImmutable $month): DateTimeImmutable
    {
        $first = $month->modify('first day of this month')->setTime(0, 0);
        $days = array_map(fn($i) => $first->modify("+$i days"), range(0, $month->format('t') - 1));
        if ($this->nth_business_day_month) {
            // shortcut: only Monday to Friday, add a holidays table if they ever matter
            $days = array_values(array_filter($days, fn($day) => $day->format('N') <= 5));
        }
        $nth = $this->nth_day_month ?? $this->nth_business_day_month;
        return $days[min($nth, count($days)) - 1];
    }

    /* What the cron has to generate: everything from the start of the month until
     * this Sunday, which may already be in the next month */
    public function dueDates(DateTimeImmutable $today): array
    {
        $sunday = $today->modify('sunday this week')->setTime(0, 0);
        $dates = [$this->dateIn($today)];
        if ($sunday->format('Y-m') !== $today->format('Y-m')) $dates[] = $this->dateIn($sunday);

        return array_values(array_filter($dates, fn($date) =>
            $date <= $sunday &&
            (!$this->from || $date >= $this->from) &&
            (!$this->until || $date <= $this->until)));
    }
}

class TemplateRepository extends MovementRepository
{
    protected function parseTemplate(array | bool $res): ?Template
    {
        if (!$res) return null;
        $tpl = new Template();
        $this->fill($tpl, $res, 'template');
        $tpl->nth_day_month = $res['nth_day_month'];
        $tpl->nth_business_day_month = $res['nth_business_day_month'];
        $tpl->from = $res['from_date'] ? new DateTimeImmutable($res['from_date']) : null;
        $tpl->until = $res['until_date'] ? new DateTimeImmutable($res['until_date']) : null;
        return $tpl;
    }

    public function getById(int $id): ?Template
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('template')
            ->where('id = ?');

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $id, SQLITE3_INTEGER);
        return $this->parseTemplate($stmt->execute()->fetchArray());
    }

    public function getAll(): array
    {
        $qb = new QueryBuilder()
            ->select('*')
            ->from('template');

        return $this->fetchAll($this->db->query($qb->sql()), [$this, 'parseTemplate']);
    }

    /* Ids of the templates that already have their movement of that month */
    public function getTriggeredIds(DateTimeImmutable $month): array
    {
        $qb = new QueryBuilder()
            ->select('template_id')
            ->from('template_trigger_history')
            ->where('execution_date LIKE ?');

        $stmt = $this->db->prepare($qb->sql());
        $stmt->bindValue(1, $month->format('Y-m-') . '%', SQLITE3_TEXT);
        return $this->fetchAll($stmt->execute(), fn($row) => $row['template_id']);
    }

    public function save(Movement $tpl): void
    {
        $this->transaction(fn() => $this->write($tpl, 'template', [
            'nth_day_month' => $tpl->nth_day_month,
            'nth_business_day_month' => $tpl->nth_business_day_month,
            'from_date' => $tpl->from?->format('Y-m-d'),
            'until_date' => $tpl->until?->format('Y-m-d'),
        ]));
    }

    /* The movements it generated stay */
    public function delete(int $id): void
    {
        $this->transaction(fn() => $this->deleteRows($id, [
            'template_tag' => 'template_id',
            'template_trigger_history' => 'template_id',
            'template' => 'id',
        ]));
    }

    /* Generates the movement of the month of $date. False if it already had one.
     * The history and the movement are saved together, and the history is only
     * written if the month is free, so it can't be generated twice */
    public function trigger(Template $tpl, DateTimeImmutable $date, string $type): bool
    {
        $triggered = false;
        $this->transaction(function() use ($tpl, $date, $type, &$triggered) {
            // `execution_date` is the date of the movement: it decides the month
            $stmt = $this->db->prepare('INSERT INTO template_trigger_history (template_id, execution_type, execution_date)
                SELECT :id, :type, :date WHERE NOT EXISTS (
                    SELECT 1 FROM template_trigger_history WHERE template_id = :id AND execution_date LIKE :month
                )');
            $stmt->bindValue(':id', $tpl->id, SQLITE3_INTEGER);
            $stmt->bindValue(':type', $type, SQLITE3_TEXT);
            $stmt->bindValue(':date', $date->format('Y-m-d'), SQLITE3_TEXT);
            $stmt->bindValue(':month', $date->format('Y-m-') . '%', SQLITE3_TEXT);
            $stmt->execute();
            if ($this->db->changes() === 0) return;

            $mov = new Movement();
            foreach (['source', 'target', 'value', 'strategy', 'description', 'tagIds'] as $field) $mov->$field = $tpl->$field;
            $this->write($mov, 'movement', ['date' => $date->format('Y-m-d')]);
            $triggered = true;
        });
        return $triggered;
    }
}
