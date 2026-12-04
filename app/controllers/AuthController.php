<?php
require_once __DIR__ . '/../config/constants.php';
require_once __DIR__ . '/../models/BossAccount.php';
require_once __DIR__ . '/../models/Subscription.php';

class AuthController
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    private function hasExtendedUserColumns(): bool
    {
        try {
            $stmt = $this->db->query("SHOW COLUMNS FROM users LIKE 'business_name'");
            return (bool)$stmt->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function normalizeCiPhone(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw);
        if ($digits === '') {
            return '';
        }
        if (str_starts_with($digits, '225') && strlen($digits) > 10) {
            $digits = substr($digits, 3);
        }
        if (strlen($digits) === 10) {
            return '+225' . $digits;
        }
        return '+' . $digits;
    }

    public function register(): void
    {
        if (Auth::check()) {
            Auth::redirectToDashboard();
        }

        $error = null;
        $step = 'form';
        $fields = [
            'name' => '',
            'business_name' => '',
            'phone' => '',
            'whatsapp_phone' => '',
            'email' => '',
            'city' => '',
            'referral_source' => '',
        ];

        $planStmt = $this->db->prepare("SELECT id,name,price_trial,trial_days FROM subscription_plans
            WHERE code=? AND is_active=1 LIMIT 1");
        $planStmt->execute([Subscription::FREE_PLAN_CODE]);
        $freePlan = $planStmt->fetch() ?: null;
        if (!$freePlan || (int)$freePlan['price_trial'] !== 0 || (int)$freePlan['trial_days'] < 1) {
            $error = 'Les inscriptions gratuites sont momentanément indisponibles. Contactez l’administrateur.';
        }

        $pending = $_SESSION['_boss_reg_otp'] ?? null;
        if (is_array($pending) && ($pending['expires'] ?? 0) > time()) {
            $step = 'otp';
        }

        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
                http_response_code(403);
                exit('Session invalide. Rechargez la page et réessayez.');
            }

            $action = (string)($_POST['action'] ?? 'submit_form');

            if ($action === 'back_to_form') {
                unset($_SESSION['_boss_reg_otp']);
                $step = 'form';
                if (is_array($pending['fields'] ?? null)) {
                    $fields = array_merge($fields, $pending['fields']);
                }
            } elseif ($action === 'resend_otp' && is_array($pending)) {
                $pending['code'] = (string)random_int(100000, 999999);
                $pending['expires'] = time() + 600;
                $_SESSION['_boss_reg_otp'] = $pending;
                $step = 'otp';
            } elseif ($action === 'verify_otp' && is_array($pending) && ($pending['expires'] ?? 0) > time()) {
                $step = 'otp';
                $otpInput = trim((string)($_POST['otp_code'] ?? ''));
                if (!hash_equals((string)$pending['code'], $otpInput)) {
                    $error = 'Code OTP incorrect. Vérifiez les 6 chiffres saisis.';
                } else {
                    $data = $pending['fields'];
                    $passwordHash = (string)$pending['password_hash'];
                    try {
                        $this->db->beginTransaction();
                        $planStmt = $this->db->prepare("SELECT id,name,price_trial,trial_days FROM subscription_plans
                            WHERE code=? AND is_active=1 LIMIT 1 FOR UPDATE");
                        $planStmt->execute([Subscription::FREE_PLAN_CODE]);
                        $freePlan = $planStmt->fetch();
                        if (!$freePlan || (int)$freePlan['price_trial'] !== 0 || (int)$freePlan['trial_days'] < 1) {
                            $this->db->rollBack();
                            $error = 'Les inscriptions gratuites sont momentanément indisponibles.';
                        } else {
                            if ($this->hasExtendedUserColumns()) {
                                $stmt = $this->db->prepare(
                                    "INSERT INTO users (name,business_name,email,phone,whatsapp_phone,city,referral_source,password,role,is_active,phone_verified_at)
                                     VALUES (?,?,?,?,?,?,?,?,'boss',1,NOW())"
                                );
                                $stmt->execute([
                                    $data['name'],
                                    $data['business_name'],
                                    $data['email'],
                                    $data['phone'],
                                    $data['whatsapp_phone'] !== '' ? $data['whatsapp_phone'] : null,
                                    $data['city'],
                                    $data['referral_source'] !== '' ? $data['referral_source'] : null,
                                    $passwordHash,
                                ]);
                            } else {
                                $stmt = $this->db->prepare(
                                    "INSERT INTO users (name,email,phone,password,role,is_active)
                                     VALUES (?,?,?,?,'boss',1)"
                                );
                                $stmt->execute([
                                    $data['name'],
                                    $data['email'],
                                    $data['phone'],
                                    $passwordHash,
                                ]);
                            }
                            $bossId = (int)$this->db->lastInsertId();

                            (new BossAccount($this->db))->ensure($bossId);

                            $startsAt = new DateTimeImmutable('now');
                            $endsAt = $startsAt->modify('+' . (int)$freePlan['trial_days'] . ' days');
                            $stmt = $this->db->prepare("INSERT INTO subscriptions (boss_id,plan_id,period,starts_at,ends_at,status)
                                VALUES (?,?,'trial',?,?, 'active')");
                            $stmt->execute([
                                $bossId,
                                (int)$freePlan['id'],
                                $startsAt->format('Y-m-d H:i:s'),
                                $endsAt->format('Y-m-d H:i:s'),
                            ]);

                            $this->db->prepare("INSERT INTO activity_logs (user_id,action,description,ip_address) VALUES (?,?,?,?)")
                                ->execute([
                                    $bossId,
                                    'boss_register',
                                    'Inscription Boss: ' . $data['business_name'] . ' (' . $data['city'] . ')',
                                    $_SERVER['REMOTE_ADDR'] ?? null,
                                ]);

                            $this->db->commit();
                            unset($_SESSION['_boss_reg_otp']);

                            if (session_status() === PHP_SESSION_ACTIVE) {
                                session_regenerate_id(true);
                            }
                            Session::set('user_id', $bossId);
                            Session::set('user_role', ROLE_BOSS);
                            Session::set('user_name', $data['name']);
                            Session::set('boss_id', $bossId);
                            redirect('/boss/abonnement.php?welcome=1');
                        }
                    } catch (PDOException $e) {
                        if ($this->db->inTransaction()) {
                            $this->db->rollBack();
                        }
                        if ($e->getCode() === '23000') {
                            $error = 'Cette adresse e-mail est déjà associée à un compte.';
                            $step = 'form';
                            $fields = $data;
                        } else {
                            error_log('Boss signup database error: ' . $e->getMessage());
                            $error = 'La création du compte a échoué. Réessayez plus tard.';
                        }
                    } catch (Throwable $e) {
                        if ($this->db->inTransaction()) {
                            $this->db->rollBack();
                        }
                        throw $e;
                    }
                }
            } else {
                $fields = [
                    'name' => trim((string)($_POST['name'] ?? '')),
                    'business_name' => trim((string)($_POST['business_name'] ?? '')),
                    'phone' => $this->normalizeCiPhone((string)($_POST['phone'] ?? '')),
                    'whatsapp_phone' => $this->normalizeCiPhone((string)($_POST['whatsapp_phone'] ?? '')),
                    'email' => trim((string)($_POST['email'] ?? '')),
                    'city' => trim((string)($_POST['city'] ?? '')),
                    'referral_source' => trim((string)($_POST['referral_source'] ?? '')),
                ];
                $password = (string)($_POST['password'] ?? '');
                $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');

                if ($fields['name'] === '' || mb_strlen($fields['name']) > 100) {
                    $error = 'Veuillez saisir votre nom complet.';
                } elseif ($fields['business_name'] === '' || mb_strlen($fields['business_name']) > 120) {
                    $error = 'Veuillez saisir le nom de votre activité ou entreprise.';
                } elseif (!preg_match('/^\+225[0-9]{10}$/', $fields['phone'])) {
                    $error = 'Veuillez saisir un numéro de téléphone Côte d’Ivoire valide (10 chiffres).';
                } elseif ($fields['whatsapp_phone'] !== '' && !preg_match('/^\+225[0-9]{10}$/', $fields['whatsapp_phone'])) {
                    $error = 'Le numéro WhatsApp doit comporter 10 chiffres valides (ou rester vide).';
                } elseif (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 150) {
                    $error = 'Veuillez saisir une adresse e-mail valide.';
                } elseif ($fields['city'] === '') {
                    $error = 'Veuillez indiquer votre ville ou zone d’activité.';
                } elseif (strlen($password) < 8 || $password !== $passwordConfirmation) {
                    $error = 'Le mot de passe doit contenir au moins 8 caractères et être confirmé à l’identique.';
                } else {
                    $dupStmt = $this->db->prepare("SELECT id FROM users WHERE email=? OR phone=? LIMIT 1");
                    $dupStmt->execute([$fields['email'], $fields['phone']]);
                    if ($dupStmt->fetch()) {
                        $error = 'Un compte existe déjà avec cet e-mail ou ce numéro de téléphone.';
                    } else {
                        $otpCode = (string)random_int(100000, 999999);
                        $_SESSION['_boss_reg_otp'] = [
                            'code' => $otpCode,
                            'expires' => time() + 600,
                            'fields' => $fields,
                            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                        ];
                        $pending = $_SESSION['_boss_reg_otp'];
                        $step = 'otp';
                    }
                }
            }
        }

        $demoOtp = ($step === 'otp' && is_array($pending)) ? (string)$pending['code'] : null;
        $otpPhone = ($step === 'otp' && is_array($pending)) ? (string)($pending['fields']['phone'] ?? '') : '';

        require __DIR__ . '/../../views/auth/register.php';
    }
}
