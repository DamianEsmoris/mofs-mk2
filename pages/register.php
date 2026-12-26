<!DOCTYPE html>
<html>
<head>
    <title>MOFS - register</title>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="/assets/mu.sand.css"/>
    <link rel="stylesheet" href="/assets/app.css"/>
</head>
<body>
    <main class="container-fluid">
        <h1>register user</h1>

        <p>
            1. Add this key to your authenticator app:
            <a href="otpauth://totp/MOFS?secret=<?= $secret ?>&amp;issuer=MOFS">open it in the app</a>
            (on the phone), or type it:
        </p>
        <p><code><?= chunk_split($secret, 4, ' ') ?></code></p>
        <p>2. Choose a name and enter the code that the app shows. An existing name gets the new key.</p>

        <form method="post" action="/register">
            <label>name
                <input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required/>
            </label>
            <label>code
                <input type="text" name="code" inputmode="numeric" autocomplete="one-time-code" required/>
            </label>
            <?if ($error): ?>
                <p class="error" role="alert"><?= $error ?></p>
            <?endif ?>
            <button type="submit">register</button>
        </form>
        <a href="/login">go to login</a>
    </main>
</body>
</html>
