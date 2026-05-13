<?php

require_once __DIR__ . '/database.php';

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function auth_is_logged_in(): bool
{
    return isset($_SESSION['user_id']) && is_int($_SESSION['user_id']);
}

function auth_current_user(): ?array
{
    if (!auth_is_logged_in()) {
        return null;
    }

    return [
        'id' => (int) $_SESSION['user_id'],
        'name' => (string) ($_SESSION['user_name'] ?? ''),
        'email' => (string) ($_SESSION['user_email'] ?? ''),
    ];
}

function auth_user_id(): int
{
    return auth_is_logged_in() ? (int) $_SESSION['user_id'] : 0;
}

function auth_require_login(): void
{
    if (!auth_is_logged_in()) {
        header('Location: /Smart%20Job%20Application%20Tracker/auth/login.php');
        exit;
    }
}

function auth_require_guest(): void
{
    if (auth_is_logged_in()) {
        header('Location: ../index.php');
        exit;
    }
}

function auth_flash(string $key, ?string $value = null): ?string
{
    if ($value === null) {
        $message = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);

        return $message;
    }

    $_SESSION['flash'][$key] = $value;

    return null;
}

function auth_h(string|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
