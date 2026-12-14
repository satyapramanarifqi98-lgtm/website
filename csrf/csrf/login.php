<?php
// login.php - simple login, no CSRF protection needed (pre-auth)
require __DIR__ . '/config.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $users    = users_load();

    // Lab only: plaintext passwords, no rate limiting, no session regeneration
    if (isset($users[$username]) && hash_equals($users[$username]['password'], $password)) {
        $_SESSION['user'] = $username;
        header('Location: index.php');
        exit;
    }
    $error = 'Wrong username or password.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Login - CSRF Lab</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 420px; margin: 60px auto; }
        label { display: block; margin-top: 12px; }
        input[type=text], input[type=password] { width: 100%; padding: 6px; box-sizing: border-box; }
        button { margin-top: 16px; padding: 8px 16px; }
        .err { color: #b00020; margin-top: 12px; }
        code { background: #eee; padding: 2px 4px; }
    </style>
</head>
<body>
    <h1>CSRF Lab - Login</h1>
    <?php if ($error !== ''): ?>
        <p class="err"><?= e($error) ?></p>
    <?php endif; ?>
    <form method="post" action="login.php">
        <label>Username
            <input type="text" name="username" value="alice" autocomplete="off">
        </label>
        <label>Password
            <input type="password" name="password" value="password123" autocomplete="off">
        </label>
        <button type="submit">Log in</button>
    </form>
    <p>Seed account: <code>alice</code> / <code>password123</code></p>
</body>
</html>
