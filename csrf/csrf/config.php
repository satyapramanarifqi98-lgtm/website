<?php
// config.php - shared bootstrap for CSRF lab (vulnerable + secure apps)

declare(strict_types=1);

const DATA_FILE = __DIR__ . '/data/users.json';

// Realistic default: SameSite=Lax (Chrome/Firefox default behaviour)
session_set_cookie_params([
    'lifetime' => 0,
    'path'     => '/',
    'httponly' => true,
    'samesite' => 'Lax',
]);
session_start();

function users_load(): array
{
    if (!is_file(DATA_FILE)) {
        @mkdir(dirname(DATA_FILE), 0777, true);
        $seed = [
            'alice' => [
                'password' => 'password123',
                'email'    => 'alice@lab.local',
                'balance'  => 1000,
            ],
        ];
        file_put_contents(DATA_FILE, json_encode($seed, JSON_PRETTY_PRINT));
    }
    return json_decode((string) file_get_contents(DATA_FILE), true) ?: [];
}

function users_save(array $users): void
{
    file_put_contents(DATA_FILE, json_encode($users, JSON_PRETTY_PRINT), LOCK_EX);
}

function current_user(): ?string
{
    return $_SESSION['user'] ?? null;
}

function require_login(): string
{
    $u = current_user();
    if ($u === null) {
        header('Location: login.php');
        exit;
    }
    return $u;
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}

function flash(string $msg): void
{
    $_SESSION['flash'] = $msg;
}

function take_flash(): ?string
{
    $m = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $m;
}
