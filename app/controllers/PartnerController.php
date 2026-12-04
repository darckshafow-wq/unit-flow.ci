<?php
require_once __DIR__ . '/../services/TransactionService.php';
require_once __DIR__ . '/../models/Offer.php';
require_once __DIR__ . '/../models/BossAccount.php';
require_once __DIR__ . '/../models/Subscription.php';

class PartnerController
{
    private PDO $db;
    private int $partnerId;
    private int $bossId;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
        $this->partnerId = (int)Session::get('user_id', 0);
        $this->bossId = (int)Session::get('boss_id', 0);
    }

    private function render(string $view, array $data = []): void
    {
        $subscription = new Subscription($this->db);
        $data['clientPlatformEnabled'] = $subscription->featureEnabledForBoss($this->bossId, 'client_platform');
        $data['promoEnabled'] = $subscription->featureEnabledForBoss($this->bossId, 'promo_qr');
        $data['subscriptionAccess'] = $subscription->accessForBoss($this->bossId);
        $data['unreadNotificationsCount'] = $this->countUnreadNotifications();
        extract($data);
        require_once __DIR__ . '/../../views/partenaire/layout.php';
        partenaireLayoutContext([
            'clientPlatformEnabled' => $data['clientPlatformEnabled'],
            'promoEnabled' => $data['promoEnabled'],
            'subscriptionAccess' => $data['subscriptionAccess'],
            'unreadNotificationsCount' => $data['unreadNotificationsCount'],
        ]);
        require __DIR__ . '/../../views/partenaire/' . $view . '.php';
    }

    private function csrf(bool $requireWritable = true): void
    {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            die('Session invalide.');
        }
        if ($requireWritable) {
            try {
                (new Subscription($this->db))->assertWritable($this->bossId);
            } catch (DomainException $e) {
                bossSetFlash('error', $e->getMessage());
                redirect('/partenaire/index.php');
            }
        }
    }

    private function hasExtendedUserColumns(): bool
    {
        try {
            return (bool)$this->db->query("SHOW COLUMNS FROM users LIKE 'business_name'")->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function activeBossesForRegistration(): array
    {
        try {
            if ($this->hasExtendedUserColumns()) {
                return $this->query(
                    "SELECT id, name, business_name, city
                     FROM users
                     WHERE role='boss' AND is_active=1
                     ORDER BY COALESCE(NULLIF(business_name,''), name) ASC, id ASC"
                );
            }
            return $this->query(
                "SELECT id, name, NULL AS business_name, NULL AS city
                 FROM users
                 WHERE role='boss' AND is_active=1
                 ORDER BY name ASC, id ASC"
            );
        } catch (Throwable $e) {
            return [];
        }
    }

    public function register(): void
    {
        if (Auth::check()) {
            Auth::redirectToDashboard();
        }

        $error = null;
        $success = null;
        $bosses = $this->activeBossesForRegistration();
        $fields = [
            'name' => '',
            'phone' => '',
            'email' => '',
            'zone' => '',
            'boss_id' => '',
            'boss_identifier' => '',
        ];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
                http_response_code(403);
                die('Session invalide.');
            }

            $rawPhone = preg_replace('/\D+/', '', (string)($_POST['phone'] ?? ''));
            if (str_starts_with($rawPhone, '225') && strlen($rawPhone) > 10) {
                $rawPhone = substr($rawPhone, 3);
            }
            $normalizedPhone = strlen($rawPhone) === 10 ? '+225' . $rawPhone : ($rawPhone !== '' ? '+' . $rawPhone : '');

            $fields = [
                'name' => trim((string)($_POST['name'] ?? '')),
                'phone' => $normalizedPhone,
                'email' => trim((string)($_POST['email'] ?? '')),
                'zone' => trim((string)($_POST['zone'] ?? '')),
                'boss_id' => trim((string)($_POST['boss_id'] ?? '')),
                'boss_identifier' => trim((string)($_POST['boss_identifier'] ?? '')),
            ];
            $password = (string)($_POST['password'] ?? '');
            $confirm = (string)($_POST['password_confirmation'] ?? '');

            if ($fields['name'] === '' || mb_strlen($fields['name']) > 100) {
                $error = 'Veuillez saisir votre nom complet.';
            } elseif (!preg_match('/^\+225[0-9]{10}$/', $fields['phone'])) {
                $error = 'Veuillez saisir un numéro Côte d’Ivoire valide (10 chiffres).';
            } elseif ($fields['email'] !== '' && (!filter_var($fields['email'], FILTER_VALIDATE_EMAIL) || strlen($fields['email']) > 150)) {
                $error = 'L’adresse e-mail saisie est invalide.';
            } elseif ($fields['zone'] === '' || mb_strlen($fields['zone']) > 100) {
                $error = 'Veuillez préciser la zone ou ville où vous souhaitez travailler.';
            } elseif (strlen($password) < 8 || $password !== $confirm) {
                $error = 'Le mot de passe doit contenir au moins 8 caractères et être confirmé à l’identique.';
            } else {
                $bossId = null;
                if ($fields['boss_id'] !== '' && $fields['boss_id'] !== '__identifier__') {
                    $selectedBossId = filter_var($fields['boss_id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    $boss = $selectedBossId ? $this->queryRow(
                        "SELECT id FROM users WHERE id=? AND role='boss' AND is_active=1 LIMIT 1",
                        [$selectedBossId]
                    ) : null;
                    if (!$boss) {
                        $error = 'L’entreprise sélectionnée est introuvable ou inactive.';
                    } else {
                        $bossId = (int)$boss['id'];
                    }
                } elseif ($fields['boss_identifier'] !== '') {
                    $variants = Auth::phoneVariants($fields['boss_identifier']);
                    $ph = implode(',', array_fill(0, count($variants), '?'));
                    $boss = $this->queryRow(
                        "SELECT id FROM users WHERE role='boss' AND is_active=1 AND (email=? OR phone IN ($ph)) LIMIT 1",
                        array_merge([$fields['boss_identifier']], $variants)
                    );
                    if (!$boss) {
                        $error = 'Aucun Boss actif trouvé avec cet e-mail ou téléphone.';
                    } else {
                        $bossId = (int)$boss['id'];
                    }
                } elseif (!empty($bosses)) {
                    $error = 'Veuillez sélectionner l’entreprise déjà dans le SaaS pour laquelle vous souhaitez travailler.';
                }

                if ($error === null) {
                    $variants = Auth::phoneVariants($fields['phone']);
                    $ph = implode(',', array_fill(0, count($variants), '?'));
                    $dup = $this->queryRow("SELECT id FROM users WHERE phone IN ($ph) LIMIT 1", $variants);
                    if ($dup) {
                        $error = 'Ce numéro de téléphone est déjà enregistré.';
                    } else {
                        $digits = preg_replace('/\D+/', '', $fields['phone']);
                        $emailToSave = $fields['email'] !== '' ? $fields['email'] : ($digits . '.' . substr(bin2hex(random_bytes(2)), 0, 4) . '@partenaire.unitflow.ci');
                        $promo = strtoupper('P' . substr(bin2hex(random_bytes(4)), 0, 7));

                        try {
                            $hasZone = false;
                            try {
                                $hasZone = (bool)$this->db->query("SHOW COLUMNS FROM users LIKE 'zone'")->fetch();
                            } catch (Throwable $e) {
                                $hasZone = false;
                            }

                            if ($hasZone) {
                                $stmt = $this->db->prepare(
                                    "INSERT INTO users (boss_id, name, email, phone, zone, promo_code, qr_code, password, role, is_active)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'partenaire', 0)"
                                );
                                $stmt->execute([
                                    $bossId,
                                    $fields['name'],
                                    $emailToSave,
                                    $fields['phone'],
                                    $fields['zone'] !== '' ? $fields['zone'] : null,
                                    $promo,
                                    '/promo/' . $promo,
                                    password_hash($password, PASSWORD_DEFAULT),
                                ]);
                            } else {
                                $stmt = $this->db->prepare(
                                    "INSERT INTO users (boss_id, name, email, phone, promo_code, qr_code, password, role, is_active)
                                     VALUES (?, ?, ?, ?, ?, ?, ?, 'partenaire', 0)"
                                );
                                $stmt->execute([
                                    $bossId,
                                    $fields['name'],
                                    $emailToSave,
                                    $fields['phone'],
                                    $promo,
                                    '/promo/' . $promo,
                                    password_hash($password, PASSWORD_DEFAULT),
                                ]);
                            }

                            $newPartnerId = (int)$this->db->lastInsertId();
                            if ($bossId !== null && $newPartnerId > 0) {
                                $this->db->prepare(
                                    "INSERT IGNORE INTO partner_ceilings (partner_id, boss_id, daily_limit, monthly_limit)
                                     VALUES (?, ?, 0, 0)"
                                )->execute([$newPartnerId, $bossId]);
                            }

                            $success = 'Demande d’inscription partenaire enregistrée ! Votre compte est en attente d’activation et de plafond par l’entreprise choisie.';
                            $fields = ['name' => '', 'phone' => '', 'email' => '', 'zone' => '', 'boss_id' => '', 'boss_identifier' => ''];
                        } catch (PDOException $e) {
                            if ($e->getCode() === '23000') {
                                $error = 'Cette adresse e-mail est déjà utilisée.';
                            } else {
                                error_log('Inscription partenaire échouée: ' . $e->getMessage());
                                $error = 'Impossible d’enregistrer votre demande. Réessayez.';
                            }
                        }
                    }
                }
            }
        }

        require __DIR__ . '/../../views/partenaire/register.php';
    }

    public function dashboard(): void
    {
        $ceiling = $this->getCeiling();
        $todayStats = $this->queryRow(
            "SELECT COUNT(*) AS count,
                    COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) AS volume
             FROM transactions
             WHERE partner_id=? AND DATE(created_at)=CURDATE()",
            [$this->partnerId]
        ) ?: ['count' => 0, 'volume' => 0];
        $todayCount = (int)$todayStats['count'];
        $todayVolume = (int)$todayStats['volume'];

        $unclosed = $this->getUnclosedCashSummary();
        $cash = $unclosed['amount'];
        $cashCount = $unclosed['count'];

        $sql = "SELECT t.*, o.name AS offer_name, o.operator
                FROM transactions t
                LEFT JOIN offers o ON o.id=t.offer_id
                WHERE t.partner_id=?";
        $params = [$this->partnerId];
        $historyDays = (new Subscription($this->db))->historyDaysForBoss($this->bossId);
        if ($historyDays > 0) {
            $sql .= " AND t.created_at>=?";
            $params[] = (new DateTimeImmutable('today'))->modify('-' . ($historyDays - 1) . ' days')->format('Y-m-d 00:00:00');
        }
        $sql .= " ORDER BY t.created_at DESC LIMIT 6";
        $rows = $this->query($sql, $params);

        $this->render('dashboard', compact('ceiling', 'todayCount', 'todayVolume', 'cash', 'cashCount', 'rows'));
    }

    public function newTransaction(): void
    {
        $this->requireFeature('offer_catalog');
        $result = null;
        $offers = (new Offer($this->db))->activeForPartner($this->partnerId);
        $ceiling = $this->getCeiling();
        $preselectedPhone = trim((string)($_GET['phone'] ?? ''));

        $recentContacts = $this->query(
            "SELECT client_phone AS phone, MAX(created_at) AS last_used
             FROM transactions
             WHERE partner_id=? AND client_phone<>''
             GROUP BY client_phone
             ORDER BY last_used DESC
             LIMIT 6",
            [$this->partnerId]
        );
        $referredClients = $this->query(
            "SELECT name, phone FROM users
             WHERE role='client' AND referred_by_partner_id=? AND phone IS NOT NULL AND phone<>''
             ORDER BY name ASC LIMIT 20",
            [$this->partnerId]
        );

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            if (!consume_idempotency_key($_POST['idempotency_key'] ?? null)) {
                $result = [
                    'success' => false,
                    'message' => 'Cette transaction a déjà été soumise. Vérifiez votre historique avant de réessayer.',
                    'error_type' => 'duplicate',
                ];
            } else {
            $offerId = filter_var($_POST['offer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $phone = preg_replace('/\s+/', '', trim((string)($_POST['client_phone'] ?? '')));
            $payment = trim((string)($_POST['payment_method'] ?? 'Espèces'));
            $allowedPayments = ['Espèces', 'Wave', 'Orange Money', 'MTN MoMo', 'Moov Money'];
            if (!in_array($payment, $allowedPayments, true)) {
                $payment = 'Espèces';
            }

            if (!$offerId || $phone === '' || !preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
                $result = [
                    'success' => false,
                    'message' => !$offerId
                        ? 'Veuillez sélectionner une offre valide.'
                        : 'Veuillez saisir un numéro de téléphone client valide (8 à 15 chiffres).',
                    'error_type' => 'validation',
                ];
            } else {
                $account = new BossAccount($this->db);
                try {
                    $this->db->beginTransaction();
                    (new Subscription($this->db))->assertTransactionCapacity($this->bossId);
                    $account->ensure($this->bossId);

                    $stmt = $this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=? FOR UPDATE");
                    $stmt->execute([$this->bossId]);
                    $accountBalance = $stmt->fetchColumn();
                    if ($accountBalance === false) {
                        throw new DomainException('Compte Général du Boss introuvable.');
                    }

                    $stmt = $this->db->prepare(
                        "SELECT c.daily_limit,c.monthly_limit,c.used_today,c.used_month,
                                c.is_active,c.last_daily_reset_date,c.last_monthly_reset_date
                         FROM partner_ceilings c
                         JOIN users p ON p.id=c.partner_id
                         WHERE c.partner_id=? AND c.boss_id=? AND p.role='partenaire' AND p.is_active=1
                         FOR UPDATE"
                    );
                    $stmt->execute([$this->partnerId, $this->bossId]);
                    $ceilingRow = $stmt->fetch();
                    if (!$ceilingRow || !(bool)$ceilingRow['is_active']) {
                        throw new DomainException('Aucun plafond actif n’est configuré pour votre compte.');
                    }

                    $today = date('Y-m-d');
                    $monthStart = date('Y-m-01');
                    if (empty($ceilingRow['last_daily_reset_date']) || $ceilingRow['last_daily_reset_date'] < $today) {
                        $ceilingRow['used_today'] = 0;
                        $stmt = $this->db->prepare("UPDATE partner_ceilings SET used_today=0,last_daily_reset_date=? WHERE partner_id=?");
                        $stmt->execute([$today, $this->partnerId]);
                    }
                    if (empty($ceilingRow['last_monthly_reset_date']) || $ceilingRow['last_monthly_reset_date'] < $monthStart) {
                        $ceilingRow['used_month'] = 0;
                        $stmt = $this->db->prepare("UPDATE partner_ceilings SET used_month=0,last_monthly_reset_date=? WHERE partner_id=?");
                        $stmt->execute([$monthStart, $this->partnerId]);
                    }

                    $stmt = $this->db->prepare(
                        "SELECT o.id, o.name, o.operator, bo.sale_price AS price, o.operator_price AS cost
                         FROM offers o
                         JOIN boss_offers bo ON bo.offer_id=o.id AND bo.boss_id=?
                         WHERE o.id=? AND o.is_active=1 AND bo.is_active=1
                         FOR UPDATE"
                    );
                    $stmt->execute([$this->bossId, $offerId]);
                    $offer = $stmt->fetch();
                    if (!$offer) {
                        throw new DomainException('Cette offre est invalide ou a été désactivée par votre Boss.');
                    }

                    $txService = new TransactionService($this->db);
                    $txService->assertPhoneMatchesOperator($phone, (string)$offer['operator']);

                    $salePrice = (int)$offer['price'];
                    $operatorCost = (int)$offer['cost'];
                    if ($salePrice > (int)$ceilingRow['daily_limit'] - (int)$ceilingRow['used_today']) {
                        throw new DomainException('Plafond journalier insuffisant pour effectuer cette vente.');
                    }
                    if ($salePrice > (int)$ceilingRow['monthly_limit'] - (int)$ceilingRow['used_month']) {
                        throw new DomainException('Plafond mensuel insuffisant pour effectuer cette vente.');
                    }
                    if ((int)$accountBalance < $operatorCost) {
                        throw new DomainException('Service momentanément indisponible. Contactez votre Boss pour réapprovisionner le compte.');
                    }

                    $reference = 'TX-' . date('YmdHis') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
                    $stmt = $this->db->prepare(
                        "INSERT INTO transactions
                         (reference,boss_id,partner_id,offer_id,client_phone,amount,cost,payment_method,status,executed_at)
                         VALUES (?,?,?,?,?,?,?,?,?,NOW())"
                    );
                    $stmt->execute([$reference, $this->bossId, $this->partnerId, $offerId, $phone, $salePrice, $operatorCost, $payment, 'success']);
                    $transactionId = (int)$this->db->lastInsertId();

                    $stmt = $this->db->prepare(
                        "UPDATE partner_ceilings SET used_today=used_today+?,used_month=used_month+?
                         WHERE partner_id=? AND boss_id=?"
                    );
                    $stmt->execute([$salePrice, $salePrice, $this->partnerId, $this->bossId]);

                    $account->debitForTransaction(
                        $this->bossId,
                        $this->partnerId,
                        $transactionId,
                        $operatorCost,
                        'Débit automatique pour la transaction ' . $reference
                    );

                    if (!$txService->generateCommission($transactionId)) {
                        throw new RuntimeException('La commission de la transaction n’a pas pu être enregistrée.');
                    }

                    $commissionAmount = (int)$this->scalar("SELECT COALESCE(SUM(amount),0) FROM commissions WHERE transaction_id=?", [$transactionId]);
                    $this->db->commit();

                    $ceiling = $this->getCeiling();
                    $result = [
                        'success' => true,
                        'message' => 'Transaction réussie',
                        'transaction_id' => $transactionId,
                        'reference' => $reference,
                        'offer_name' => $offer['name'],
                        'operator' => $offer['operator'],
                        'client_phone' => $phone,
                        'amount' => $salePrice,
                        'payment_method' => $payment,
                        'commission_amount' => $commissionAmount,
                        'executed_at' => date('Y-m-d H:i:s'),
                    ];
                } catch (DomainException $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    $msg = $e->getMessage();
                    $errorType = stripos($msg, 'plafond') !== false
                        ? 'ceiling'
                        : (str_contains($msg, 'ne correspond pas à l’opérateur') ? 'operator_mismatch' : 'domain');
                    $result = ['success' => false, 'message' => $msg, 'error_type' => $errorType];
                } catch (Throwable $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    error_log('Transaction partenaire annulée: ' . $e->getMessage());
                    $result = [
                        'success' => false,
                        'message' => 'Transaction non effectuée. Aucun débit ni mouvement n’a été conservé. Réessayez ou contactez le Boss.',
                        'error_type' => 'system',
                    ];
                }
            }
            }
        }

        $partnerRule = $this->queryRow(
            "SELECT commission_rate, commission_fixed_amount FROM users WHERE id=?",
            [$this->partnerId]
        ) ?: ['commission_rate' => 0, 'commission_fixed_amount' => 0];

        $this->render('new-transaction', compact('offers', 'result', 'ceiling', 'preselectedPhone', 'recentContacts', 'referredClients', 'partnerRule'));
    }

    public function history(): void
    {
        $status = isset($_GET['status']) ? (string)$_GET['status'] : '';
        $phone = isset($_GET['phone']) ? trim((string)$_GET['phone']) : '';
        $date = isset($_GET['date']) ? (string)$_GET['date'] : '';
        $period = isset($_GET['period']) ? (string)$_GET['period'] : ($date !== '' ? 'custom' : 'all');

        $sql = "SELECT t.*, o.name AS offer_name, o.operator
                FROM transactions t
                LEFT JOIN offers o ON o.id=t.offer_id
                WHERE t.partner_id=?";
        $params = [$this->partnerId];

        $historyDays = (new Subscription($this->db))->historyDaysForBoss($this->bossId);
        if ($historyDays > 0) {
            $sql .= " AND t.created_at>=?";
            $params[] = (new DateTimeImmutable('today'))->modify('-' . ($historyDays - 1) . ' days')->format('Y-m-d 00:00:00');
        }
        if ($status !== '' && in_array($status, ['pending', 'success', 'failed', 'cancelled'], true)) {
            $sql .= " AND t.status=?";
            $params[] = $status;
        } else {
            $status = '';
        }
        if ($phone !== '') {
            $sql .= " AND (t.client_phone LIKE ? OR t.reference LIKE ? OR o.name LIKE ?)";
            $params[] = "%$phone%";
            $params[] = "%$phone%";
            $params[] = "%$phone%";
        }

        if ($date !== '') {
            $sql .= " AND DATE(t.created_at)=?";
            $params[] = $date;
        } elseif ($period === 'today') {
            $sql .= " AND DATE(t.created_at)=CURDATE()";
        } elseif ($period === 'week') {
            $sql .= " AND t.created_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY)";
        } elseif ($period === 'month') {
            $sql .= " AND YEAR(t.created_at)=YEAR(CURDATE()) AND MONTH(t.created_at)=MONTH(CURDATE())";
        } else {
            $period = 'all';
        }

        $sql .= " ORDER BY t.created_at DESC LIMIT 200";
        $rows = $this->query($sql, $params);
        $totalVolume = 0;
        $successCount = 0;
        foreach ($rows as $row) {
            if ($row['status'] === 'success') {
                $totalVolume += (int)$row['amount'];
                $successCount++;
            }
        }

        $this->render('history', compact('rows', 'status', 'phone', 'date', 'period', 'totalVolume', 'successCount'));
    }

    public function transactionDetail(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            bossSetFlash('error', 'Transaction introuvable.');
            redirect('/partenaire/historique.php');
        }

        $transaction = $this->queryRow(
            "SELECT t.id, t.reference, t.offer_id, t.client_phone, t.amount, t.payment_method, t.status,
                    t.operator_response, t.executed_at, t.created_at,
                    o.name AS offer_name, o.operator, o.type AS offer_type, o.description AS offer_description,
                    COALESCE((SELECT SUM(c.amount) FROM commissions c WHERE c.transaction_id=t.id AND c.partner_id=t.partner_id), 0) AS commission_amount,
                    (SELECT c.status FROM commissions c WHERE c.transaction_id=t.id AND c.partner_id=t.partner_id ORDER BY c.id DESC LIMIT 1) AS commission_status
             FROM transactions t
             LEFT JOIN offers o ON o.id=t.offer_id
             WHERE t.id=? AND t.partner_id=?
             LIMIT 1",
            [$id, $this->partnerId]
        );

        if (!$transaction) {
            bossSetFlash('error', 'Transaction introuvable ou accès non autorisé.');
            redirect('/partenaire/historique.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'cancel_pending') {
            $this->csrf();
            if ($transaction['status'] === 'pending' && empty($transaction['executed_at'])) {
                $stmt = $this->db->prepare(
                    "UPDATE transactions SET status='cancelled' WHERE id=? AND partner_id=? AND status='pending' AND executed_at IS NULL"
                );
                $stmt->execute([$id, $this->partnerId]);
                bossSetFlash('success', 'La souscription en attente a été annulée avant traitement.');
            } else {
                bossSetFlash('error', 'Impossible d’annuler une souscription déjà traitée.');
            }
            redirect('/partenaire/transaction-detail.php?id=' . $id);
        }

        $this->render('transaction-detail', compact('transaction'));
    }

    public function ceiling(): void
    {
        $ceiling = $this->getCeiling();
        $this->render('ceiling', compact('ceiling'));
    }

    public function cash(): void
    {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            if (!consume_idempotency_key($_POST['idempotency_key'] ?? null)) {
                bossSetFlash('error', 'Cette demande de clôture a déjà été envoyée.');
                redirect('/partenaire/ma-caisse.php');
            }
            $unclosed = $this->getUnclosedCashSummary();
            $amount = $unclosed['amount'];
            $count = $unclosed['count'];
            $periodStart = $unclosed['period_start'] ?? date('Y-m-d H:i:s');

            if ($amount <= 0 || $count <= 0) {
                bossSetFlash('error', 'Aucun montant à reverser pour le moment.');
                redirect('/partenaire/ma-caisse.php');
            }

            $pendingClosure = $this->queryRow(
                "SELECT id FROM cash_closures WHERE partner_id=? AND status IN ('open','closed') LIMIT 1",
                [$this->partnerId]
            );
            if ($pendingClosure) {
                bossSetFlash('error', 'Une demande de clôture de caisse est déjà en attente de validation par votre Boss.');
                redirect('/partenaire/ma-caisse.php');
            }

            $remitMethod = trim((string)($_POST['remit_method'] ?? 'Espèces'));
            $allowedRemit = ['Espèces', 'Wave', 'Orange Money', 'MTN MoMo', 'Moov Money', 'Virement'];
            if (!in_array($remitMethod, $allowedRemit, true)) {
                $remitMethod = 'Espèces';
            }
            $note = 'Mode de reversement : ' . $remitMethod;

            $stmt = $this->db->prepare(
                "INSERT INTO cash_closures
                 (boss_id,partner_id,period_start,period_end,total_transactions,total_amount,amount_collected,status,notes)
                 VALUES (?,?,?,NOW(),?,?,?,'closed',?)"
            );
            $stmt->execute([$this->bossId, $this->partnerId, $periodStart, $count, $amount, $amount, $note]);
            bossSetFlash('success', 'Demande de validation envoyée au Boss (' . $remitMethod . ').');
            redirect('/partenaire/ma-caisse.php');
        }

        $unclosed = $this->getUnclosedCashSummary();
        $amount = $unclosed['amount'];
        $count = $unclosed['count'];
        $pendingClosure = $this->queryRow(
            "SELECT * FROM cash_closures WHERE partner_id=? AND status IN ('open','closed') ORDER BY created_at DESC LIMIT 1",
            [$this->partnerId]
        );
        $history = $this->query(
            "SELECT * FROM cash_closures WHERE partner_id=? ORDER BY created_at DESC LIMIT 50",
            [$this->partnerId]
        );
        $this->render('cash', compact('amount', 'count', 'pendingClosure', 'history'));
    }

    public function promo(): void
    {
        $this->requireFeature('promo_qr');
        $partner = $this->queryRow("SELECT name, promo_code, qr_code FROM users WHERE id=?", [$this->partnerId]);
        if ($partner && empty($partner['promo_code'])) {
            $code = strtoupper('P' . substr(bin2hex(random_bytes(4)), 0, 7));
            $qr = '/promo/' . $code;
            $stmt = $this->db->prepare("UPDATE users SET promo_code=?, qr_code=? WHERE id=?");
            $stmt->execute([$code, $qr, $this->partnerId]);
            $partner['promo_code'] = $code;
            $partner['qr_code'] = $qr;
        }
        $count = (int)$this->scalar("SELECT COUNT(*) FROM users WHERE role='client' AND referred_by_partner_id=?", [$this->partnerId]);
        $this->render('promo', compact('partner', 'count'));
    }

    public function clients(): void
    {
        $this->requireFeature('client_platform');
        $search = trim((string)($_GET['q'] ?? ''));
        $sql = "SELECT u.id, u.name, u.phone, u.email, u.created_at,
                       (SELECT COUNT(*) FROM transactions t WHERE t.client_phone=u.phone AND t.partner_id=?) AS transaction_count,
                       (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.client_phone=u.phone AND t.partner_id=? AND t.status='success') AS volume
                FROM users u
                WHERE u.role='client' AND u.referred_by_partner_id=?";
        $params = [$this->partnerId, $this->partnerId, $this->partnerId];
        if ($search !== '') {
            $sql .= " AND (u.name LIKE ? OR u.phone LIKE ?)";
            $params[] = "%$search%";
            $params[] = "%$search%";
        }
        $sql .= " ORDER BY u.created_at DESC";
        $rows = $this->query($sql, $params);
        $this->render('clients', compact('rows', 'search'));
    }

    public function clientDetail(): void
    {
        $this->requireFeature('client_platform');
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            bossSetFlash('error', 'Client introuvable.');
            redirect('/partenaire/mes-clients.php');
        }

        $client = $this->queryRow(
            "SELECT id, name, phone, email, created_at
             FROM users
             WHERE id=? AND role='client' AND referred_by_partner_id=?
             LIMIT 1",
            [$id, $this->partnerId]
        );
        if (!$client) {
            bossSetFlash('error', 'Client introuvable ou non rattaché à votre code.');
            redirect('/partenaire/mes-clients.php');
        }

        $transactions = [];
        $stats = ['count' => 0, 'success_count' => 0, 'volume' => 0];
        if (!empty($client['phone'])) {
            $transactions = $this->query(
                "SELECT t.*, o.name AS offer_name, o.operator
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.partner_id=? AND t.client_phone=?
                 ORDER BY t.created_at DESC
                 LIMIT 50",
                [$this->partnerId, $client['phone']]
            );
            foreach ($transactions as $tx) {
                $stats['count']++;
                if ($tx['status'] === 'success') {
                    $stats['success_count']++;
                    $stats['volume'] += (int)$tx['amount'];
                }
            }
        }

        $this->render('client-detail', compact('client', 'transactions', 'stats'));
    }

    public function createClient(): void
    {
        $this->requireFeature('client_platform');
        $name = '';
        $phone = '';
        $email = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $name = trim((string)($_POST['name'] ?? ''));
            $phone = preg_replace('/\s+/', '', trim((string)($_POST['phone'] ?? '')));
            $rawEmail = trim((string)($_POST['email'] ?? ''));
            $cleanDigits = preg_replace('/[^0-9]/', '', $phone);
            $email = $rawEmail !== '' ? $rawEmail : ($cleanDigits !== '' ? $cleanDigits . '.' . substr(bin2hex(random_bytes(3)), 0, 6) . '@client.local' : '');

            if ($name === '' || mb_strlen($name) > 100 || $phone === '' || !preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
                bossSetFlash('error', 'Veuillez renseigner un nom et un numéro de téléphone valide (8 à 15 chiffres).');
            } elseif ($rawEmail !== '' && !filter_var($rawEmail, FILTER_VALIDATE_EMAIL)) {
                bossSetFlash('error', 'Adresse e-mail invalide.');
            } else {
                $existing = $this->queryRow(
                    "SELECT id FROM users WHERE phone=? AND boss_id=? AND role='client' LIMIT 1",
                    [$phone, $this->bossId]
                );
                if ($existing) {
                    bossSetFlash('error', 'Un client avec ce numéro de téléphone existe déjà.');
                } else {
                    $stmt = $this->db->prepare(
                        "INSERT INTO users (boss_id,referred_by_partner_id,name,email,phone,password,role,is_active)
                         VALUES (?,?,?,?,?,?,?,1)"
                    );
                    try {
                        $stmt->execute([
                            $this->bossId,
                            $this->partnerId,
                            $name,
                            $email,
                            $phone,
                            password_hash(bin2hex(random_bytes(8)), PASSWORD_DEFAULT),
                            'client',
                        ]);
                        $clientId = (int)$this->db->lastInsertId();
                        bossSetFlash('success', 'Client inscrit et rattaché à votre code promo.');
                        redirect('/partenaire/client-detail.php?id=' . $clientId);
                    } catch (Throwable $e) {
                        error_log('Création client partenaire échouée: ' . $e->getMessage());
                        bossSetFlash('error', 'Impossible de créer ce client. Vérifiez les informations.');
                    }
                }
            }
        }
        $this->render('create-client', compact('name', 'phone', 'email'));
    }

    public function commissions(): void
    {
        $statusFilter = isset($_GET['status']) && in_array($_GET['status'], ['pending', 'paid'], true)
            ? (string)$_GET['status']
            : '';

        $summary = $this->queryRow(
            "SELECT COALESCE(SUM(amount),0) AS total,
                    COALESCE(SUM(CASE WHEN status='pending' THEN amount ELSE 0 END),0) AS pending,
                    COALESCE(SUM(CASE WHEN status='paid' THEN amount ELSE 0 END),0) AS paid,
                    COALESCE(SUM(CASE WHEN MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) THEN amount ELSE 0 END),0) AS period
             FROM commissions
             WHERE partner_id=?",
            [$this->partnerId]
        ) ?: ['total' => 0, 'pending' => 0, 'paid' => 0, 'period' => 0];

        $total = (int)$summary['total'];
        $pending = (int)$summary['pending'];
        $paid = (int)$summary['paid'];
        $period = (int)$summary['period'];

        $partnerRule = $this->queryRow(
            "SELECT commission_rate, commission_fixed_amount FROM users WHERE id=?",
            [$this->partnerId]
        ) ?: ['commission_rate' => 0, 'commission_fixed_amount' => 0];

        $sql = "SELECT c.*, t.reference, t.client_phone, t.amount AS transaction_amount, o.name AS offer_name, o.operator
                FROM commissions c
                LEFT JOIN transactions t ON t.id=c.transaction_id
                LEFT JOIN offers o ON o.id=t.offer_id
                WHERE c.partner_id=?";
        $params = [$this->partnerId];
        if ($statusFilter !== '') {
            $sql .= " AND c.status=?";
            $params[] = $statusFilter;
        }
        $sql .= " ORDER BY c.created_at DESC LIMIT 150";
        $rows = $this->query($sql, $params);

        $this->render('commissions', compact('total', 'pending', 'paid', 'period', 'partnerRule', 'statusFilter', 'rows'));
    }

    public function profile(): void
    {
        $extraSelect = $this->hasExtendedUserColumns()
            ? ", u.zone, COALESCE(NULLIF(b.business_name,''), b.name) AS agency_name"
            : ", NULL AS zone, b.name AS agency_name";
        $partner = $this->queryRow(
            "SELECT u.id, u.name, u.email, u.phone, u.promo_code, u.commission_rate, u.commission_fixed_amount, u.created_at,
                    b.name AS boss_name{$extraSelect}
             FROM users u
             LEFT JOIN users b ON b.id=u.boss_id
             WHERE u.id=?",
            [$this->partnerId]
        );
        $ceiling = $this->getCeiling();
        $clientsCount = (int)$this->scalar("SELECT COUNT(*) FROM users WHERE role='client' AND referred_by_partner_id=?", [$this->partnerId]);
        $this->render('profile', compact('partner', 'ceiling', 'clientsCount'));
    }

    public function editProfile(): void
    {
        $partner = $this->queryRow(
            "SELECT id, name, email, phone FROM users WHERE id=?",
            [$this->partnerId]
        );
        if (!$partner) {
            redirect('/auth/logout.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf(false);
            $action = (string)($_POST['action'] ?? 'info');

            if ($action === 'password') {
                $current = (string)($_POST['current_password'] ?? '');
                $newPass = (string)($_POST['new_password'] ?? '');
                $confirm = (string)($_POST['confirm_password'] ?? '');
                $hash = (string)$this->scalar("SELECT password FROM users WHERE id=?", [$this->partnerId]);

                if ($current === '' || !password_verify($current, $hash)) {
                    bossSetFlash('error', 'Mot de passe actuel incorrect.');
                } elseif (strlen($newPass) < 8) {
                    bossSetFlash('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
                } elseif ($newPass !== $confirm) {
                    bossSetFlash('error', 'Les nouveaux mots de passe ne correspondent pas.');
                } else {
                    $stmt = $this->db->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->execute([password_hash($newPass, PASSWORD_DEFAULT), $this->partnerId]);
                    bossSetFlash('success', 'Mot de passe mis à jour avec succès.');
                    redirect('/partenaire/profil.php');
                }
            } else {
                $name = trim((string)($_POST['name'] ?? ''));
                $phone = preg_replace('/\s+/', '', trim((string)($_POST['phone'] ?? '')));

                if ($name === '' || mb_strlen($name) > 100) {
                    bossSetFlash('error', 'Veuillez saisir un nom valide (max 100 caractères).');
                } elseif ($phone !== '' && !preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
                    bossSetFlash('error', 'Numéro de téléphone invalide (8 à 15 chiffres).');
                } else {
                    $stmt = $this->db->prepare("UPDATE users SET name=?, phone=? WHERE id=?");
                    $stmt->execute([$name, $phone !== '' ? $phone : null, $this->partnerId]);
                    Session::set('user_name', $name);
                    bossSetFlash('success', 'Profil mis à jour.');
                    redirect('/partenaire/profil.php');
                }
            }

            $partner = $this->queryRow("SELECT id, name, email, phone FROM users WHERE id=?", [$this->partnerId]);
        }

        $this->render('edit-profile', compact('partner'));
    }

    public function notifications(): void
    {
        $items = $this->buildNotifications();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf(false);
            $seenIds = Session::get('partner_seen_notifications', []);
            if (!is_array($seenIds)) {
                $seenIds = [];
            }
            if (isset($_POST['mark_all_read'])) {
                foreach ($items as $item) {
                    $seenIds[$item['id']] = true;
                }
                Session::set('partner_seen_notifications', $seenIds);
                bossSetFlash('success', 'Toutes les notifications ont été marquées comme lues.');
            }
            redirect('/partenaire/notifications.php');
        }

        $this->render('notifications', compact('items'));
    }

    private function buildNotifications(): array
    {
        $seenIds = Session::get('partner_seen_notifications', []);
        if (!is_array($seenIds)) {
            $seenIds = [];
        }
        $items = [];

        $ceiling = $this->getCeiling();
        if ($ceiling['daily_percent'] >= 100) {
            $id = 'ceil-daily-full-' . date('Y-m-d');
            $items[] = [
                'id' => $id,
                'type' => 'danger',
                'icon' => 'gpp_bad',
                'title' => 'Plafond journalier atteint',
                'message' => 'Vous avez atteint 100% de votre plafond journalier (' . formatMoney($ceiling['daily_limit']) . '). Les ventes reprendront après réinitialisation ou ajustement par votre Boss.',
                'time' => date('Y-m-d H:i:s'),
                'link' => '/partenaire/mon-plafond.php',
                'read' => !empty($seenIds[$id]),
            ];
        } elseif ($ceiling['daily_percent'] >= 80) {
            $id = 'ceil-daily-warn-' . date('Y-m-d');
            $items[] = [
                'id' => $id,
                'type' => 'warning',
                'icon' => 'warning',
                'title' => 'Plafond journalier bientôt atteint',
                'message' => 'Vous avez utilisé ' . $ceiling['daily_percent'] . '% de votre plafond du jour. Il reste ' . formatMoney($ceiling['remaining_daily']) . '.',
                'time' => date('Y-m-d H:i:s'),
                'link' => '/partenaire/mon-plafond.php',
                'read' => !empty($seenIds[$id]),
            ];
        }

        if ($ceiling['monthly_percent'] >= 85) {
            $id = 'ceil-month-warn-' . date('Y-m');
            $items[] = [
                'id' => $id,
                'type' => $ceiling['monthly_percent'] >= 100 ? 'danger' : 'warning',
                'icon' => 'calendar_month',
                'title' => 'Alerte plafond mensuel (' . $ceiling['monthly_percent'] . '%)',
                'message' => 'Il vous reste ' . formatMoney($ceiling['remaining_monthly']) . ' sur votre plafond mensuel.',
                'time' => date('Y-m-d H:i:s'),
                'link' => '/partenaire/mon-plafond.php',
                'read' => !empty($seenIds[$id]),
            ];
        }

        $closures = $this->query(
            "SELECT id, amount_collected, status, validated_at, created_at, notes
             FROM cash_closures
             WHERE partner_id=?
             ORDER BY COALESCE(validated_at, created_at) DESC
             LIMIT 10",
            [$this->partnerId]
        );
        foreach ($closures as $c) {
            $id = 'cash-' . $c['id'] . '-' . $c['status'];
            if ($c['status'] === 'validated') {
                $items[] = [
                    'id' => $id,
                    'type' => 'success',
                    'icon' => 'verified',
                    'title' => 'Caisse validée par le Boss',
                    'message' => 'Votre reversement de ' . formatMoney($c['amount_collected']) . ' a été validé.',
                    'time' => $c['validated_at'] ?: $c['created_at'],
                    'link' => '/partenaire/ma-caisse.php',
                    'read' => !empty($seenIds[$id]),
                ];
            } else {
                $isLate = stripos((string)($c['notes'] ?? ''), 'retard') !== false;
                $items[] = [
                    'id' => $id,
                    'type' => $isLate ? 'danger' : 'info',
                    'icon' => $isLate ? 'schedule' : 'hourglass_top',
                    'title' => $isLate ? 'Caisse marquée en retard' : 'Demande de caisse en attente',
                    'message' => 'Clôture de ' . formatMoney($c['amount_collected']) . ($isLate ? ' marquée en retard par le Boss.' : ' en attente de validation.'),
                    'time' => $c['created_at'],
                    'link' => '/partenaire/ma-caisse.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }
        }

        $paidCommissions = $this->query(
            "SELECT c.id, c.amount, c.paid_at, c.created_at, t.reference
             FROM commissions c
             LEFT JOIN transactions t ON t.id=c.transaction_id
             WHERE c.partner_id=? AND c.status='paid'
             ORDER BY COALESCE(c.paid_at, c.created_at) DESC
             LIMIT 8",
            [$this->partnerId]
        );
        foreach ($paidCommissions as $comm) {
            $id = 'comm-paid-' . $comm['id'];
            $items[] = [
                'id' => $id,
                'type' => 'success',
                'icon' => 'payments',
                'title' => 'Commission versée',
                'message' => formatMoney($comm['amount']) . ' payée' . (!empty($comm['reference']) ? ' (' . $comm['reference'] . ')' : '') . '.',
                'time' => $comm['paid_at'] ?: $comm['created_at'],
                'link' => '/partenaire/mes-commissions.php',
                'read' => !empty($seenIds[$id]),
            ];
        }

        $failedTx = $this->query(
            "SELECT t.id, t.reference, t.client_phone, t.amount, t.created_at, o.name AS offer_name
             FROM transactions t
             LEFT JOIN offers o ON o.id=t.offer_id
             WHERE t.partner_id=? AND t.status='failed'
             ORDER BY t.created_at DESC
             LIMIT 5",
            [$this->partnerId]
        );
        foreach ($failedTx as $tx) {
            $id = 'tx-fail-' . $tx['id'];
            $items[] = [
                'id' => $id,
                'type' => 'danger',
                'icon' => 'error',
                'title' => 'Transaction échouée',
                'message' => ($tx['offer_name'] ?: 'Offre') . ' pour ' . $tx['client_phone'] . ' (' . formatMoney($tx['amount']) . ') a échoué.',
                'time' => $tx['created_at'],
                'link' => '/partenaire/transaction-detail.php?id=' . (int)$tx['id'],
                'read' => !empty($seenIds[$id]),
            ];
        }

        usort($items, static fn(array $a, array $b): int => strcmp((string)$b['time'], (string)$a['time']));
        return $items;
    }

    private function countUnreadNotifications(): int
    {
        $count = 0;
        foreach ($this->buildNotifications() as $item) {
            if (empty($item['read'])) {
                $count++;
            }
        }
        return $count;
    }

    private function getUnclosedCashSummary(): array
    {
        $lastClosureEnd = $this->scalar(
            "SELECT MAX(period_end) FROM cash_closures WHERE partner_id=? AND status IN ('closed','validated')",
            [$this->partnerId]
        );
        $since = $lastClosureEnd ?: '1970-01-01 00:00:00';
        $row = $this->queryRow(
            "SELECT COALESCE(SUM(amount),0) AS amount,
                    COUNT(*) AS count,
                    MIN(created_at) AS period_start
             FROM transactions
             WHERE partner_id=? AND status='success' AND created_at>?
               AND client_id IS NULL
               AND (operator_response IS NULL OR (operator_response NOT LIKE 'SELF_SERVICE%' AND operator_response <> 'BOSS_DIRECT'))",
            [$this->partnerId, $since]
        );
        return [
            'amount' => (int)($row['amount'] ?? 0),
            'count' => (int)($row['count'] ?? 0),
            'period_start' => $row['period_start'] ?? null,
        ];
    }

    private function getCeiling(): array
    {
        $row = $this->queryRow(
            "SELECT daily_limit, monthly_limit, used_today, used_month, last_daily_reset_date, last_monthly_reset_date
             FROM partner_ceilings WHERE partner_id=?",
            [$this->partnerId]
        );
        $row = $row ?: [
            'daily_limit' => 0,
            'monthly_limit' => 0,
            'used_today' => 0,
            'used_month' => 0,
            'last_daily_reset_date' => null,
            'last_monthly_reset_date' => null,
        ];
        $today = date('Y-m-d');
        $monthStart = date('Y-m-01');
        if (!empty($row['daily_limit']) && (empty($row['last_daily_reset_date']) || $row['last_daily_reset_date'] < $today)) {
            $row['used_today'] = 0;
        }
        if (!empty($row['monthly_limit']) && (empty($row['last_monthly_reset_date']) || $row['last_monthly_reset_date'] < $monthStart)) {
            $row['used_month'] = 0;
        }

        $row['remaining_daily'] = max(0, (int)$row['daily_limit'] - (int)$row['used_today']);
        $row['remaining_monthly'] = max(0, (int)$row['monthly_limit'] - (int)$row['used_month']);
        $row['daily_percent'] = $row['daily_limit'] ? min(100, (int)round($row['used_today'] * 100 / $row['daily_limit'])) : 0;
        $row['monthly_percent'] = $row['monthly_limit'] ? min(100, (int)round($row['used_month'] * 100 / $row['monthly_limit'])) : 0;
        return $row;
    }

    private function requireFeature(string $feature): void
    {
        if (!(new Subscription($this->db))->featureEnabledForBoss($this->bossId, $feature)) {
            bossSetFlash('error', 'Cette fonctionnalité n’est pas incluse dans le plan du Boss.');
            redirect('/partenaire/index.php');
        }
    }

    private function scalar(string $sql, array $params = [])
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchColumn();
    }

    private function query(string $sql, array $params = []): array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    private function queryRow(string $sql, array $params = []): ?array
    {
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
