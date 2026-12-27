<?$tags = new TagRepository()->getAll() ?>
<!DOCTYPE html>
<html>
<head>
    <title>MOFS - tags</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="/assets/mu.sand.css"/>
    <link rel="stylesheet" href="/assets/app.css"/>
</head>
<body>
    <main class="container-fluid">
        <header class="page-header">
            <h1>tags</h1>
            <div class="links">
                <a href="/calendar">calendar</a>
                <a href="/logout">logout</a>
            </div>
        </header>

        <ul class="account-list">
            <?foreach ($tags as $tag): ?>
                <li>
                    <span class="name"><?= htmlspecialchars($tag->description) ?></span>
                    <form method="post" action="/tag/disable" onsubmit="return confirm('Disable this tag?')">
                        <input type="hidden" name="id" value="<?= $tag->id ?>"/>
                        <button type="submit" class="outline secondary">disable</button>
                    </form>
                </li>
            <?endforeach ?>
        </ul>

        <form method="post" action="/tag">
            <label>new tag
                <input type="text" name="description" required pattern=".*\S.*" title="The tag needs a name"/>
            </label>
            <button type="submit">add new tag</button>
        </form>
    </main>
</body>
</html>
