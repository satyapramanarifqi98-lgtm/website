<?php
// index.php - VULNERABLE version: state-changing action with no CSRF token
require __DIR__ . '/config.php';

$user  = require_login();
$users = users_load();

if (isset($_GET['logout'])) {
    session_destroy();
    header('Location: login.php');
    exit;
}

// VULNERABILITY: $_REQUEST accepts GET too, and there is no token / Origin check / POST requirement
if (isset($_REQUEST['email'])) {
    $newEmail = (string) $_REQUEST['email'];
    $users[$user]['email'] = $newEmail;
    users_save($users);
    flash('Email changed to ' . $newEmail);
    header('Location: index.php');
    exit;
}

$me    = users_load()[$user];
$flash = take_flash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Account - CSRF Lab (vulnerable)</title>
    <style>
        body { font-family: system-ui, sans-serif; max-width: 640px; margin: 40px auto; }
        .card { border: 1px solid #ddd; border-radius: 6px; padding: 16px; margin-bottom: 16px; }
        .banner { background: #fdecea; border: 1px solid #f5c2c0; padding: 10px; border-radius: 4px; }
        .ok { background: #e8f5e9; border: 1px solid #b7dfb9; padding: 10px; border-radius: 4px; }
        input[type=email] { padding: 6px; width: 260px; }
        button { padding: 6px 14px; }
        table { border-collapse: collapse; }
        td { padding: 4px 10px 4px 0; }
    </style>
</head>
<body>
    <p><a href="index.php?logout=1">Log out</a> | vulnerable page | <a href="secure.php">secure comparison</a></p>

    <h1>My Account</h1>

    <?php if ($flash !== null): ?>
        <p class="ok"><?= e($flash) ?></p>
    <?php endif; ?>

    <div class="card">
        <table>
            <tr><td>User</td><td><strong><?= e($user) ?></strong></td></tr>
            <tr><td>Email</td><td><strong><?= e($me['email']) ?></strong></td></tr>
            <tr><td>Balance</td><td><strong><?= e((string) $me['balance']) ?></strong></td></tr>
        </table>
    </div>

    <div class="card">
        <h2>Change email</h2>
        <form method="post" action="index.php">
            <input type="email" name="email" value="<?= e($me['email']) ?>" required>
            <button type="submit">Save</button>
        </form>
    </div>

    <p class="banner">
        Vulnerable: no anti-CSRF token, action also accepts GET
        (<code>index.php?email=...</code>), no Origin/Referer check.
    </p>
</body>
</html>
