<?php
/* Everything the calendar shows comes from distribute(): which days a movement
 * falls on, and with how much. Amounts are in cents */
class Calendar {
    /* Null unless it's a real date in Y-m-d */
    static public function parseDate(string $s): ?DateTimeImmutable {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $s);
        return $date && $date->format('Y-m-d') === $s ? $date : null;
    }

    /* Weeks of the month, each one as a list of days. They go from Monday to
     * Sunday, but the first and last ones are cut to fit the month */
    static public function weeks(DateTimeImmutable $date): array {
        $first = $date->modify('first day of this month');
        $weeks = [];
        for ($i = 0; $i < (int) $date->format('t'); $i++) {
            $day = $first->modify("+$i days");
            if ($i === 0 || $day->format('N') === '1') $weeks[] = [];
            $weeks[array_key_last($weeks)][] = $day;
        }
        return $weeks;
    }

    /* Returns ['Y-m-d' => cents]. The parts always add up to the total */
    static public function distribute(Movement $mov): array {
        $month = array_merge(...self::weeks($mov->date));
        $days = match ($mov->strategy) {
            Strategy::OneShot => [$mov->date],
            Strategy::Proation => $month,
            // Same day of the week, from the start date until the end of the month
            Strategy::DynamicProation => array_filter($month, fn($day) =>
                $day->format('Y-m-d') >= $mov->date->format('Y-m-d') && $day->format('N') === $mov->date->format('N')),
        };

        $total = $mov->cents();
        $count = count($days);
        $result = [];
        foreach (array_values($days) as $i => $day) {
            $result[$day->format('Y-m-d')] = (int) (round($total * ($i + 1) / $count) - round($total * $i / $count));
        }
        return $result;
    }

    /* Returns ['assigned' => cents, 'used' => cents] for each week:
     * what enters the account and what leaves it */
    static public function summary(array $weeks, array $movements, Account $acc): array {
        $rows = [];
        foreach ($weeks as $week) $rows[] = ['assigned' => 0, 'used' => 0];

        foreach ($movements as $mov) {
            $type = $mov->target->id === $acc->id ? 'assigned' : 'used';
            $distribution = self::distribute($mov);
            foreach ($weeks as $i => $week) {
                foreach ($week as $day) $rows[$i][$type] += $distribution[$day->format('Y-m-d')] ?? 0;
            }
        }
        return $rows;
    }

    /* 123456 => 1.234,56 and -123456 => (1.234,56) */
    static public function money(int $cents): string {
        $s = number_format(abs($cents) / 100, 2, ',', '.');
        return $cents < 0 ? "($s)" : $s;
    }
}
