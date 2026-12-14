<?php
// secure.php - same feature, protected with a per-session CSRF token
require __DIR__ . '/config.php';

$user  = require_login();
$users = users_load();

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// One token per session, generated lazily
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$token = $_SESSION['csrf_token'];

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $sent = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($token, $sent)) {
        http_response_code(403);
        $error = 'Invalid CSRF token. Request rejected.';
    } else {
        $newEmail = trim((string) ($_POST['email'] ?? ''));
        if (filter_var($newEmail, FILTER_VALIDATE_EMAIL) === false) {
            $error = 'Invalid email address.';
        } else {
            $users[$user]['email'] = $newEmail;
            users_save($users);
            flash('Email changed to ' . $newEmail);
            header('Location: secure.php');
            exit;
        }
    }
}

$me    = users_load()[$user];
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Account - CSRF Lab (secure)</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 40px auto; }
        .card { border: 1px solid #ddd; border-radius: 6px; padding: 16px; margin-bottom: 16px; }
        .banner { background: #e8f5e9; border: 1px solid #b7dfb9; padding: 10px; border-radius: 4px; }
        .err { background: #fdecea; border: 1px solid #f5c2c0; padding: 10px; border-radius: 4px; }
        .ok { background: #e8f5e9; border: 1px solid #b7dfb9; padding: 10px; border-radius: 4px; }
        input[type=email] { padding: 6px; width: 260px; }
        button { padding: 6px 14px; }
        table { border-collapse: collapse; }
        td { padding: 4px 10px 4px 0; }
    </style>
</head>
<body>
    <p><a href="secure.php?logout=1">Log out</a> | secure page | <a href="index.php">vulnerable comparison</a></p>

    <h1>My Account (CSRF token protected)</h1>

    <?php if ($flash !== null): ?>
        <p class="ok"><?= e($flash) ?></p>
    <?php endif; ?>
    <?php if ($error !== ''): ?>
        <p class="err"><?= e($error) ?></p>
    <?php endif; ?>

    <div class="card">
        <table>
            <tr><td>User</td><td><strong><?= e($user) ?></strong></td></tr>
            <tr><td>Email</td><td><strong><?= e($me['email']) ?></strong></td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Change email</h2>
        <form method="post" action="secure.php">
            <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
            <input type="email" name="email" value="<?= e($me['email']) ?>" required>
            <button type="submit">Save</button>
        </form>
    </div>

    <p class="banner">
        Protected: POST only + per-session token compared with <code>hash_equals()</code>.
        Replaying the same request from another origin fails with <strong>403</strong>.
    </p>
</body>
</html>
