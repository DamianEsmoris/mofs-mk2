<!DOCTYPE html>
<html>
<head>
    <title>MOFS - calendar</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="/assets/mu.sand.css"/>
    <link rel="stylesheet" href="/assets/app.css"/>
    <script src="/assets/htmx.js"></script>
    <script src="/assets/preferences.js"></script>
    <script src="/assets/shortcuts.js"></script>
</head>
<body>
    <!-- The accounts are in the local storage, so every request from here sends them -->
    <main class="container-fluid wide" hx-vals="js:{...preferences()}">
        <div hx-get="/calendar/view?<?= htmlspecialchars(http_build_query($_GET)) ?>" hx-trigger="load">loading…</div>

        <button class="floating" aria-label="add movement" aria-keyshortcuts="n" title="add movement (shortcut: N)" hx-get="/movement/form" hx-target="#movement-form">+</button>

        <!-- Opens once htmx has loaded the form. Clicking outside the article closes it -->
        <dialog onclick="if (event.target === this) this.close()">
            <article id="movement-form" hx-on::after-swap="this.closest('dialog').showModal()"></article>
        </dialog>
    </main>
</body>
</html>
