<?php
require_once __DIR__ . '/../core/Database.php';

function bossPdo(): ?PDO
{
    try {
        return Database::getInstance()->getConnection();
    } catch (Throwable $e) {
        return null;
    }
}

function bossFlash(): ?array
{
    $flash = $_SESSION['_boss_flash'] ?? null;
    unset($_SESSION['_boss_flash']);
    return $flash;
}

function bossSetFlash(string $type, string $message): void
{
    $_SESSION['_boss_flash'] = ['type' => $type, 'message' => $message];
}
