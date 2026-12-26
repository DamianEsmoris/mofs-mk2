<!DOCTYPE html>
<html>
<head>
    <title>MOFS - login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="/assets/mu.sand.css"/>
    <link rel="stylesheet" href="/assets/app.css"/>
</head>
<body>
    <main class="container-fluid">
        <h1>MOFS</h1>

        <form method="post" action="/login">
            <label>user
                <select name="user" required>
                    <?foreach ($users as $user): ?>
                        <option value="<?= $user->id ?>" <?= $user->id == ($_POST['user'] ?? 0) || $user->name === ($registered['name'] ?? null) ? 'selected' : '' ?>><?= htmlspecialchars($user->name) ?></option>
                    <?endforeach ?>
                </select>
            </label>
            <label>code
                <input type="text" name="code" value="<?= htmlspecialchars($registered['code'] ?? '') ?>" inputmode="numeric" autocomplete="one-time-code" required autofocus/>
            </label>
            <label>stay logged in
                <select name="remember">
                    <option value="">15 minutes</option>
                    <option value="1">until I log out</option>
                </select>
            </label>
            <?if ($error): ?>
                <p class="error" role="alert"><?= $error ?></p>
            <?endif ?>
            <button type="submit">log in</button>
        </form>
        <a href="/register">register a user</a>
    </main>
</body>
</html>
