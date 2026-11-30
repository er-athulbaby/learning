<?php
declare(strict_types=1);

function current_user(): ?array
{
    static $u = false;
    if ($u === false) {
        $u = null;
        if (isset($_SESSION['uid'])) {
            $u = q('SELECT id, name, username, role FROM users WHERE id = ? AND active = 1', [$_SESSION['uid']])->fetch() ?: null;
        }
    }
    return $u;
}

function require_login(string $role): array
{
    $u = current_user();
    if (!$u) redirect('login');
    if ($role !== 'any' && $u['role'] !== $role) {
        http_response_code(403);
        exit('Not allowed.');
    }
    return $u;
}

function attempt_login(string $username, string $password): bool
{
    $u = q('SELECT id, password_hash FROM users WHERE username = ? AND active = 1', [$username])->fetch();
    if (!$u || !password_verify($password, $u['password_hash'])) return false;
    session_regenerate_id(true);
    $_SESSION['uid'] = $u['id'];
    return true;
}

function csrf_token(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function csrf_check(): void
{
    if (!hash_equals(csrf_token(), (string)($_POST['csrf'] ?? ''))) {
        http_response_code(400);
        exit('This form expired. Go back, reload the page and try again.');
    }
}
