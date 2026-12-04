<?php
function redirect(string $url): void
{
    header("Location: $url");
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function asset(string $path): string
{
    return '/assets/' . ltrim($path, '/');
}

function formatMoney($amount): string
{
    return number_format((float)$amount, 0, ',', ' ') . ' FCFA';
}

function formatDate(?string $date): string
{
    if (!$date) return '-';
    return date('d/m/Y H:i', strtotime($date));
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

function old(string $key, $default = '')
{
    return $_SESSION['_old'][$key] ?? $default;
}

function idempotency_field(): string
{
    $token = bin2hex(random_bytes(16));
    if (!isset($_SESSION['_idempotency_tokens']) || !is_array($_SESSION['_idempotency_tokens'])) {
        $_SESSION['_idempotency_tokens'] = [];
    }
    if (count($_SESSION['_idempotency_tokens']) > 30) {
        $_SESSION['_idempotency_tokens'] = array_slice($_SESSION['_idempotency_tokens'], -20, null, true);
    }
    $_SESSION['_idempotency_tokens'][$token] = time();
    return '<input type="hidden" name="idempotency_key" value="' . e($token) . '">';
}

function consume_idempotency_key(?string $token): bool
{
    $token = trim((string)$token);
    if ($token === '') {
        return true; // Backward compatibility if a caller does not send one
    }
    if (!isset($_SESSION['_idempotency_tokens'][$token])) {
        return false;
    }
    unset($_SESSION['_idempotency_tokens'][$token]);
    return true;
}
