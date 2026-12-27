<?php
$tplRepo = new TemplateRepository();
$templates = $tplRepo->getAll();
$triggered = $tplRepo->getTriggeredIds(new DateTimeImmutable('today'));
?>
<!DOCTYPE html>
<html>
<head>
    <title>MOFS - templates</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="/assets/mu.sand.css"/>
    <link rel="stylesheet" href="/assets/app.css"/>
    <script src="/assets/htmx.js"></script>
    <script src="/assets/preferences.js"></script>
    <script src="/assets/shortcuts.js"></script>
</head>
<body>
    <!-- The accounts are in the local storage, so every request from here sends them -->
    <main class="container-fluid" hx-vals="js:{...preferences()}">
        <header class="page-header">
            <h1>templates</h1>
            <div class="links">
                <a href="/calendar">calendar</a>
                <a href="/logout">logout</a>
            </div>
        </header>

        <ul class="account-list">
            <?foreach ($templates as $tpl): ?>
                <li>
                    <span class="name">
                        <?= htmlspecialchars($tpl->description ?: $tpl->source->description . ' → ' . $tpl->target->description) ?>
                        <small><?= $tpl->nth_business_day_month ? 'business ' : '' ?>day <?= $tpl->nth_day_month ?? $tpl->nth_business_day_month ?>, <?= str_replace('-', ' ', $tpl->strategy->value) ?></small>
                    </span>
                    <span class="balance"><?= Calendar::money($tpl->cents()) ?></span>
                    <button class="outline contrast" hx-get="/template/form?id=<?= $tpl->id ?>" hx-target="#movement-form">edit</button>
                    <?if (in_array($tpl->id, $triggered)): ?>
                        <button class="outline secondary" title="already triggered this month" disabled>done</button>
                    <?else: ?>
                        <form method="post" action="/template/trigger" onsubmit="return confirm('Generate the movement of this month?')">
                            <input type="hidden" name="id" value="<?= $tpl->id ?>"/>
                            <button type="submit" class="outline secondary">trigger</button>
                        </form>
                    <?endif ?>
                </li>
            <?endforeach ?>
        </ul>

        <button hx-get="/template/form" hx-target="#movement-form">add new template</button>

        <!-- Opens once htmx has loaded the form. Clicking outside the article closes it -->
        <dialog onclick="if (event.target === this) this.close()">
            <article id="movement-form" hx-on::after-swap="this.closest('dialog').showModal()"></article>
        </dialog>
    </main>
</body>
</html>
