<? /* Variables: see MovementController::calendar() */
$url = fn($day, $view) => "/calendar?view=$view&amp;date=" . $day->format('Y-m-d');
$view = $isWeek ? 'week' : 'month';
$total = array_sum(array_column($summary, 'assigned'));
$used = array_sum(array_column($summary, 'used'));
$label = fn($mov) => htmlspecialchars($mov->description ?: $mov->source->description . ' → ' . $mov->target->description);
$sign = fn($mov) => $mov->target->id === $acc->id ? 'in' : 'out';
?>
<header class="page-header calendar-header">
    <h1>
        <?= $date->format('M Y') ?><?= $isWeek ? ', week ' . ($weekIndex + 1) : '' ?>
        <small><?= htmlspecialchars($acc->description) ?></small>
    </h1>
    <nav class="links">
        <a href="<?= $url($days[0]->modify('-1 day'), $view) ?>" aria-label="previous <?= $view ?>">←</a>
        <a href="/calendar?view=<?= $view ?>">today</a>
        <a href="<?= $url(end($days)->modify('+1 day'), $view) ?>" aria-label="next <?= $view ?>">→</a>
        <a href="<?= $url($date, 'month') ?>" aria-keyshortcuts="m" title="shortcut: M" <?= $isWeek ? '' : 'aria-current="page"' ?>>month</a>
        <a href="<?= $url($date, 'week') ?>" aria-keyshortcuts="w" title="shortcut: W" <?= $isWeek ? 'aria-current="page"' : '' ?>>week</a>
    </nav>
    <div class="links">
        <a href="/accounts">accounts</a>
        <a href="/logout">logout</a>
    </div>
</header>

<?if ($proations): ?>
    <ul class="proations">
        <?foreach ($proations as $mov): ?>
            <li>
                <button class="movement <?= $sign($mov) ?>" hx-get="/movement/form?id=<?= $mov->id ?>" hx-target="#movement-form">
                    <span><?= $label($mov) ?></span> <b><?= Calendar::money($mov->cents()) ?></b>
                </button>
            </li>
        <?endforeach ?>
    </ul>
<?endif ?>

<div class="weekdays <?= $view ?>" aria-hidden="true">
    <?foreach (array_slice($grid, 0, 7) as $day): ?>
        <span><?= $day->format('D') ?></span>
    <?endforeach ?>
</div>
<ol class="calendar <?= $view ?>">
    <?foreach ($grid as $day): ?>
        <li class="<?= $day == new DateTimeImmutable('today') ? 'today' : '' ?> <?= $day->format('Y-m') === $date->format('Y-m') ? '' : 'outside' ?>">
            <a class="day" href="<?= $url($day, 'week') ?>" aria-label="<?= $day->format('l j F') ?>"><span class="weekday"><?= $day->format('D') ?></span> <?= $day->format('j') ?></a>
            <?foreach ($byDay[$day->format('Y-m-d')] ?? [] as [$mov, $cents]): ?>
                <button class="movement <?= $sign($mov) ?> <?= $day == $mov->date ? '' : 'repeated' ?>" aria-label="<?= $label($mov) . ' ' . Calendar::money($cents) ?>" hx-get="/movement/form?id=<?= $mov->id ?>" hx-target="#movement-form">
                    <span><?= $label($mov) ?></span> <b><?= Calendar::money($cents) ?></b>
                </button>
            <?endforeach ?>
        </li>
    <?endforeach ?>
</ol>

<div class="overflow-auto">
    <table class="summary">
        <thead>
            <tr><th>week</th><th>start</th><th>end</th><th>assigned</th><th>used</th><th>remaining</th></tr>
        </thead>
        <tbody>
            <?foreach ($weeks as $i => $week): ?>
                <?$remaining = $summary[$i]['assigned'] - $summary[$i]['used'] ?>
                <tr class="<?= $isWeek && $i === $weekIndex ? 'current' : '' ?>">
                    <td><a href="<?= $url($week[0], 'week') ?>"><?= $i + 1 ?></a></td>
                    <td><?= $week[0]->format('j/m/Y') ?></td>
                    <td><?= end($week)->format('j/m/Y') ?></td>
                    <td><?= Calendar::money($summary[$i]['assigned']) ?></td>
                    <td><?= Calendar::money($summary[$i]['used']) ?></td>
                    <td class="<?= $remaining < 0 ? 'negative' : 'positive' ?>"><?= Calendar::money($remaining) ?></td>
                </tr>
            <?endforeach ?>
        </tbody>
    </table>
</div>
<dl class="totals">
    <div><dt>assigned</dt><dd><?= Calendar::money($total) ?></dd></div>
    <div><dt>used<?= $total ? ' (' . round($used * 100 / $total) . '%)' : '' ?></dt><dd><?= Calendar::money($used) ?></dd></div>
    <div><dt>remaining</dt><dd class="<?= $total < $used ? 'negative' : 'positive' ?>"><?= Calendar::money($total - $used) ?></dd></div>
</dl>
