<?php
require_once __DIR__ . '/Session.php';
require_once __DIR__ . '/Database.php';

class Auth
{
    public static function phoneVariants(string $raw): array
    {
        $clean = preg_replace('/\s+/', '', trim($raw));
        $digits = preg_replace('/\D+/', '', $clean);
        $variants = [];
        if ($clean !== '') {
            $variants[] = $clean;
        }
        if ($digits !== '') {
            if (strlen($digits) === 10) {
                $variants[] = $digits;
                $variants[] = '+225' . $digits;
                $variants[] = '225' . $digits;
            } elseif (str_starts_with($digits, '225') && strlen($digits) === 13) {
                $local = substr($digits, 3);
                $variants[] = '+' . $digits;
                $variants[] = $digits;
                $variants[] = $local;
            } else {
                $variants[] = $digits;
                $variants[] = '+' . $digits;
            }
        }
        return array_values(array_unique(array_filter($variants, static fn($v) => $v !== '')));
    }

    public static function attempt(string $identifier, string $password): bool
    {
        $db = Database::getInstance()->getConnection();
        $variants = self::phoneVariants($identifier);
        $placeholders = implode(',', array_fill(0, count($variants), '?'));
        $sql = "SELECT * FROM users WHERE is_active = 1 AND (email = ?";
        $params = [trim($identifier)];
        if ($placeholders !== '') {
            $sql .= " OR phone IN ($placeholders)";
            $params = array_merge($params, $variants);
        }
        $sql .= ") LIMIT 1";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_regenerate_id(true);
            }
            Session::set('user_id', $user['id']);
            Session::set('user_role', $user['role']);
            Session::set('user_name', $user['name']);
            Session::set('boss_id', $user['boss_id'] ?? $user['id']);
            return true;
        }
        return false;
    }

    public static function check(): bool
    {
        return Session::has('user_id');
    }

    public static function userId()
    {
        return Session::get('user_id');
    }

    public static function role()
    {
        return Session::get('user_role');
    }

    public static function isBoss(): bool
    {
        return self::role() === ROLE_BOSS;
    }

    public static function isSuperAdmin(): bool
    {
        return self::role() === ROLE_SUPER_ADMIN;
    }

    public static function isPartenaire(): bool
    {
        return self::role() === ROLE_PARTENAIRE;
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            header('Location: /auth/login.php');
            exit;
        }
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare("SELECT is_active, role FROM users WHERE id=? LIMIT 1");
            $stmt->execute([(int)self::userId()]);
            $row = $stmt->fetch();
            if (!$row || (int)$row['is_active'] !== 1 || $row['role'] !== self::role()) {
                self::logout();
                header('Location: /auth/login.php');
                exit;
            }
        } catch (Throwable $e) {
            // Do not crash on transient DB read; write operations re-verify inside transactions
        }
    }

    public static function requireRole(string $role): void
    {
        self::requireLogin();
        if (self::role() !== $role) {
            http_response_code(403);
            die("Accès refusé.");
        }
        if ($role===ROLE_CLIENT) {
            require_once __DIR__ . '/../models/Subscription.php';
            $userId=(int)Session::get('user_id',0);
            $bossId=(int)Session::get('boss_id',0);
            if ($bossId>0 && $bossId!==$userId) {
                $subscription=new Subscription();
                if (!$subscription->activeForBoss($bossId)||!$subscription->featureEnabledForBoss($bossId,'client_platform')) {
                    http_response_code(403);
                    die('La plateforme Client n’est pas incluse dans le plan actif du Boss.');
                }
            }
        }
    }

    public static function redirectToDashboard(): void
    {
        if (self::isSuperAdmin()) {
            header('Location: /superadmin/index.php');
            exit;
        }
        if (self::isBoss()) {
            header('Location: /boss/index.php');
            exit;
        }
        if (self::isPartenaire()) {
            header('Location: /partenaire/index.php');
            exit;
        }
        if (self::role() === ROLE_CLIENT) {
            header('Location: /client/index.php');
            exit;
        }
        http_response_code(403);
        exit('Accès refusé.');
    }
}
