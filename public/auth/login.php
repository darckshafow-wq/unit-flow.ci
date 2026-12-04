<?php
require_once __DIR__ . '/../../app/config/constants.php';
require_once __DIR__ . '/../../app/core/Session.php';
require_once __DIR__ . '/../../app/core/Auth.php';
require_once __DIR__ . '/../../app/core/Database.php';
require_once __DIR__ . '/../../app/helpers/functions.php';

Session::start();

if (Auth::check()) {
    Auth::redirectToDashboard();
}

function loginUserDirect(array $user): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_regenerate_id(true);
    }
    Session::set('user_id', (int)$user['id']);
    Session::set('user_role', $user['role']);
    Session::set('user_name', $user['name']);
    Session::set('boss_id', $user['boss_id'] ?? $user['id']);
    Auth::redirectToDashboard();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $quickRole = trim((string)($_POST['quick_role'] ?? ''));

    if ($quickRole !== '') {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
            $error = "Session expirée. Rechargez la page et réessayez.";
        } else {
            try {
                $db = Database::getInstance()->getConnection();
                $user = null;

                if ($quickRole === 'super_admin') {
                    $stmt = $db->query(
                        "SELECT * FROM users WHERE is_active=1 AND role='super_admin' ORDER BY id ASC LIMIT 1"
                    );
                    $user = $stmt->fetch() ?: null;
                    if (!$user) {
                        $demoEmail = 'superadmin@unitflow.ci';
                        $existing = $db->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
                        $existing->execute([$demoEmail]);
                        $row = $existing->fetch();
                        if ($row) {
                            $db->prepare("UPDATE users SET role='super_admin', is_active=1 WHERE id=?")->execute([(int)$row['id']]);
                            $row['role'] = 'super_admin';
                            $row['is_active'] = 1;
                            $user = $row;
                        } else {
                            $ins = $db->prepare(
                                "INSERT INTO users (name, email, phone, password, role, is_active)
                                 VALUES ('Super Admin', ?, '0700000000', ?, 'super_admin', 1)"
                            );
                            $ins->execute([$demoEmail, password_hash('SuperAdmin@2026', PASSWORD_DEFAULT)]);
                            $newId = (int)$db->lastInsertId();
                            $st = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
                            $st->execute([$newId]);
                            $user = $st->fetch() ?: null;
                        }
                    }
                } elseif ($quickRole === 'admin') {
                    $stmt = $db->query(
                        "SELECT * FROM users
                         WHERE is_active=1 AND role='boss'
                         ORDER BY (email='admin') DESC, id ASC
                         LIMIT 1"
                    );
                    $user = $stmt->fetch() ?: null;
                    if (!$user) {
                        $error = "Aucun compte Admin/Boss actif trouvé dans la base de données.";
                    }
                } elseif ($quickRole === 'partenaire') {
                    $stmt = $db->query(
                        "SELECT * FROM users
                         WHERE is_active=1 AND role='partenaire'
                         ORDER BY id ASC
                         LIMIT 1"
                    );
                    $user = $stmt->fetch() ?: null;
                    if (!$user) {
                        $error = "Aucun compte Partenaire actif trouvé dans la base de données.";
                    }
                } elseif ($quickRole === 'client') {
                    $stmt = $db->query(
                        "SELECT u.*
                         FROM users u
                         LEFT JOIN subscriptions s ON s.boss_id=u.boss_id AND s.status='active' AND s.starts_at<=NOW() AND s.ends_at>NOW()
                         LEFT JOIN subscription_plans p ON p.id=s.plan_id AND p.is_active=1
                         WHERE u.is_active=1 AND u.role='client'
                           AND (u.boss_id IS NULL OR p.has_client_platform=1)
                         ORDER BY u.id ASC
                         LIMIT 1"
                    );
                    $user = $stmt->fetch() ?: null;
                    if (!$user) {
                        $partnerRow = $db->query(
                            "SELECT p.id, p.boss_id
                             FROM users p
                             JOIN subscriptions s ON s.boss_id=p.boss_id AND s.status='active' AND s.starts_at<=NOW() AND s.ends_at>NOW()
                             JOIN subscription_plans sp ON sp.id=s.plan_id AND sp.is_active=1 AND sp.has_client_platform=1
                             WHERE p.role='partenaire' AND p.is_active=1
                             ORDER BY p.id ASC
                             LIMIT 1"
                        )->fetch();
                        $bossId = $partnerRow ? (int)$partnerRow['boss_id'] : null;
                        $partnerId = $partnerRow ? (int)$partnerRow['id'] : null;
                        $demoEmail = 'client.demo.' . substr(bin2hex(random_bytes(3)), 0, 6) . '@unitflow.ci';
                        $insert = $db->prepare(
                            "INSERT INTO users (boss_id, referred_by_partner_id, name, email, phone, password, role, is_active)
                             VALUES (?, ?, 'Client Démo', ?, '0700002001', ?, 'client', 1)"
                        );
                        $insert->execute([
                            $bossId,
                            $partnerId,
                            $demoEmail,
                            password_hash('ClientDemo@2026', PASSWORD_DEFAULT),
                        ]);
                        $newId = (int)$db->lastInsertId();
                        $stmt = $db->prepare("SELECT * FROM users WHERE id=? LIMIT 1");
                        $stmt->execute([$newId]);
                        $user = $stmt->fetch() ?: null;
                    }
                } else {
                    $error = "Rôle de connexion rapide invalide.";
                }

                if ($user) {
                    loginUserDirect($user);
                }
            } catch (Throwable $e) {
                $error = "Connexion à la base de données indisponible. Vérifiez MySQL.";
            }
        }
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = "Veuillez remplir tous les champs.";
        } else {
            try {
                if (Auth::attempt($email, $password)) {
                    Auth::redirectToDashboard();
                } else {
                    $error = "Email ou mot de passe incorrect.";
                }
            } catch (Throwable $e) {
                $error = "Connexion à la base de données indisponible. Vérifiez MySQL.";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="theme-color" content="#0B2239">
    <title>Connexion - UnitFlow CI</title>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800;900&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap">
    <link rel="stylesheet" href="/assets/css/auth.css">
</head>
<body>
    <div class="auth-shell">
        <div class="auth-showcase">
            <a href="/" class="auth-logo">
                <span class="auth-logo-mark" aria-hidden="true">
                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none">
                        <path d="M6 5v8a6 6 0 0 0 12 0V5" stroke="#fff" stroke-width="3.2" stroke-linecap="round"/>
                        <circle cx="18" cy="5" r="2.2" fill="#0B2239"/>
                    </svg>
                </span>
                <span class="auth-logo-text">
                    <strong>UnitFlow <span>CI</span></strong>
                    <small>Transferts • Abonnements • Croissance</small>
                </span>
            </a>
            <h2>Digitalisez vos <span>transferts d’unités</span> en Côte d’Ivoire</h2>
            <p>Pilotez votre réseau de partenaires, plafonds, caisses et clients depuis un espace unique.</p>
            <div class="auth-points">
                <div class="auth-point"><span class="material-symbols-outlined">bolt</span><span>Ventes rapides MTN, Orange &amp; Moov sans code USSD</span></div>
                <div class="auth-point"><span class="material-symbols-outlined">account_balance_wallet</span><span>Plafonds dynamiques, caisse et commissions automatisées</span></div>
                <div class="auth-point"><span class="material-symbols-outlined">workspace_premium</span><span>Abonnements évolutifs avec déblocage immédiat</span></div>
            </div>
        </div>

        <div class="login-card">
            <h1>Connexion <span>UnitFlow</span></h1>
            <p class="subtitle">Accédez à votre tableau de bord</p>
            <?php if ($error): ?>
                <div class="alert alert-error"><?= e($error) ?></div>
            <?php endif; ?>
            <form method="POST" action="">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label for="email">E-mail ou téléphone (+225)</label>
                    <input type="text" id="email" name="email" required autocomplete="username" placeholder="07 00 00 00 01 ou nom@exemple.com">
                </div>
                <div class="form-group">
                    <label for="password">Mot de passe</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>
                <button type="submit" class="btn btn-primary">Se connecter</button>
            </form>

            <div class="quick-divider">Connexion rapide (BD)</div>
            <form method="POST" action="" class="quick-login-grid">
                <?= csrf_field() ?>
                <button type="submit" name="quick_role" value="super_admin" class="btn btn-quick super">
                    <span class="material-symbols-outlined">shield_person</span>
                    <span>Super Admin</span>
                </button>
                <button type="submit" name="quick_role" value="admin" class="btn btn-quick admin">
                    <span class="material-symbols-outlined">admin_panel_settings</span>
                    <span>Admin (Boss)</span>
                </button>
                <button type="submit" name="quick_role" value="partenaire" class="btn btn-quick partner">
                    <span class="material-symbols-outlined">handshake</span>
                    <span>Partenaire</span>
                </button>
                <button type="submit" name="quick_role" value="client" class="btn btn-quick client">
                    <span class="material-symbols-outlined">person</span>
                    <span>Client</span>
                </button>
            </form>

            <p class="auth-link">Créer un compte : <a href="/auth/register.php">Boss</a> · <a href="/client/register.php">Client</a> · <a href="/partenaire/register.php">Partenaire</a></p>
            <p class="auth-link" style="margin-top:8px"><a href="/">← Retour à l’accueil</a></p>
        </div>
    </div>
</body>
</html>
