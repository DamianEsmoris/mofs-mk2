<?php
const PAGE_SIZE = 100;
$movRepo = new MovementRepository();
$search = trim($_GET['q'] ?? '');
$pages = max(1, (int) ceil($movRepo->count($search) / PAGE_SIZE));
$page = min($pages, max(1, (int) ($_GET['page'] ?? 1)));
$movements = $movRepo->getPage($page - 1, PAGE_SIZE, $search);
$pageUrl = fn(int $page) => '/movements?' . htmlspecialchars(http_build_query(array_filter(['q' => $search, 'page' => $page], fn($value) => $value !== '')));
?>
<!DOCTYPE html>
<html>
<head>
    <title>MOFS - movements</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="/assets/mu.sand.css"/>
    <link rel="stylesheet" href="/assets/app.css"/>
    <script src="/assets/htmx.js"></script>
    <script src="/assets/shortcuts.js"></script>
</head>
<body>
    <main class="container-fluid">
        <header class="page-header">
            <h1>movements</h1>
            <div class="links">
                <a href="/calendar">calendar</a>
                <a href="/logout">logout</a>
            </div>
        </header>

        <form class="search" role="search" action="/movements">
            <input type="search" name="q" value="<?= htmlspecialchars($search) ?>" placeholder="description" aria-label="search by description"/>
            <button type="submit">search</button>
        </form>

        <?if (!$movements): ?>
            <p>no movements found</p>
        <?endif ?>
        <ul class="account-list">
            <?foreach ($movements as $mov): ?>
                <li>
                    <button class="row" hx-get="/movement/form?id=<?= $mov->id ?>" hx-target="#movement-form">
                        <small>#<?= $mov->id ?></small>
                        <span class="name">
                            <?= htmlspecialchars($mov->description ?: 'no description') ?>
                            <small><?= $mov->date->format('j/n/Y') ?>, <?= htmlspecialchars($mov->source->description . ' → ' . $mov->target->description) ?></small>
                        </span>
                        <span class="balance"><?= Calendar::money($mov->cents()) ?></span>
                    </button>
                </li>
            <?endforeach ?>
        </ul>

        <nav class="page-header" aria-label="pages">
            <span><?if ($page > 1): ?><a href="<?= $pageUrl($page - 1) ?>">← newer</a><?endif ?></span>
            <small>page <?= $page ?> of <?= $pages ?></small>
            <span><?if ($page < $pages): ?><a href="<?= $pageUrl($page + 1) ?>">older →</a><?endif ?></span>
        </nav>

        <!-- Opens once htmx has loaded the form. Clicking outside the article closes it -->
        <dialog onclick="if (event.target === this) this.close()">
            <article id="movement-form" hx-on::after-swap="this.closest('dialog').showModal()"></article>
        </dialog>
    </main>
</body>
</html>
