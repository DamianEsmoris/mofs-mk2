<?php

require_once "models/account.inc.php";
require_once "helpers/calendar.inc.php";

$accRepo = new AccountRepository();
$showDisabled = !empty($_GET['disabled']);
$accs = $accRepo->getAll($showDisabled);
$balances = $accRepo->getBalances(new DateTimeImmutable('today'));

?>

<!DOCTYPE html>
<html>
<head>
    <title>MOFS - accounts</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="assets/mu.sand.css"/>
    <link rel="stylesheet" href="assets/app.css"/>
    <script src="assets/htmx.js"></script>
    <script src="assets/preferences.js"></script>
</head>
<body>
    <main class="container-fluid">
        <header class="page-header">
            <h1>accounts</h1>
            <div class="links">
                <?if ($showDisabled): ?>
                    <a href="/accounts">hide disabled</a>
                <?else: ?>
                    <a href="/accounts?disabled=1">show disabled</a>
                <?endif ?>
                <a href="/calendar">calendar</a>
                <a href="/logout">logout</a>
            </div>
        </header>

        <ul class="account-list">
            <?foreach ($accs as $acc): ?>
                <li class="<?= $acc->disabled_at ? 'disabled' : '' ?>">
                    <span class="name"><?= htmlspecialchars($acc->description) ?></span>
                    <span class="balance <?= $balances[$acc->id] < 0 ? 'negative' : '' ?>"><?= Calendar::money($balances[$acc->id]) ?></span>
                    <button class="outline contrast" hx-get="/account/form?id=<?= $acc->id ?>" hx-target="#account-form">edit</button>
                    <?if ($acc->disabled_at): ?>
                        <form method="post" action="/account/enable">
                            <input type="hidden" name="id" value="<?= $acc->id ?>"/>
                            <button type="submit" class="outline secondary">enable</button>
                        </form>
                    <?else: ?>
                        <form method="post" action="/account/disable" onsubmit="return confirm('Disable this account?')">
                            <input type="hidden" name="id" value="<?= $acc->id ?>"/>
                            <button type="submit" class="outline secondary">disable</button>
                        </form>
                    <?endif ?>
                </li>
            <?endforeach ?>
        </ul>

        <button hx-get="/account/form" hx-target="#account-form">add new account</button>

        <form id="preferences">
            <h4>main accounts</h4>
            <?foreach (['account' => 'main account (the one in the calendar)', 'expense' => 'expense account'] as $name => $label): ?>
                <label><?= $label ?>
                    <select name="<?= $name ?>" required>
                        <option value="">select an account</option>
                        <?foreach ($accs as $acc): ?>
                            <?if (!$acc->disabled_at): ?>
                                <option value="<?= $acc->id ?>"><?= htmlspecialchars($acc->description) ?></option>
                            <?endif ?>
                        <?endforeach ?>
                    </select>
                </label>
            <?endforeach ?>
            <button type="submit">save</button>
            <span role="status"></span>
        </form>

        <!-- Opens once htmx has loaded the form. Clicking outside the article closes it -->
        <dialog onclick="if (event.target === this) this.close()">
            <article id="account-form" hx-on::after-swap="this.closest('dialog').showModal()"></article>
        </dialog>
    </main>
</body>
</html>
