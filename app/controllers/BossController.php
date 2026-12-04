<?php
require_once __DIR__ . '/../models/Partner.php';
require_once __DIR__ . '/../models/Transaction.php';
require_once __DIR__ . '/../models/User.php';
require_once __DIR__ . '/../models/Offer.php';
require_once __DIR__ . '/../models/Ceiling.php';
require_once __DIR__ . '/../models/Cash.php';
require_once __DIR__ . '/../models/Subscription.php';
require_once __DIR__ . '/../models/BossAccount.php';
require_once __DIR__ . '/../services/TransactionService.php';
require_once __DIR__ . '/../services/CeilingService.php';

class BossController
{
    private PDO $db;
    private int $bossId;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
        $this->bossId = (int)Session::get('boss_id', 0);
    }

    private function render(string $view, array $data = []): void
    {
        $subModel = new Subscription($this->db);
        $subscriptionAccess = $subModel->accessForBoss($this->bossId);
        $subscriptionUsage = $subModel->usageForBoss($this->bossId);
        $subscriptionPlans = [];
        try {
            $subscriptionPlans = $subModel->allActivePlans();
        } catch (Throwable $e) {
            $subscriptionPlans = [];
        }
        $upgradeModalReason = $_SESSION['_boss_open_upgrade_modal'] ?? null;
        unset($_SESSION['_boss_open_upgrade_modal']);

        $balanceAlert = ['level' => 'ok', 'title' => null, 'message' => null, 'balance' => 0];
        try {
            $balanceAlert = (new BossAccount($this->db))->alertSummary($this->bossId);
        } catch (Throwable $e) {
            // Keep ok fallback on transient read error
        }

        $data['subscriptionAccess'] = $subscriptionAccess;
        $data['subscriptionUsage'] = $subscriptionUsage;
        $data['balanceAlert'] = $balanceAlert;
        $unreadNotificationsCount = $this->countUnreadNotifications();
        $pageError = $data['pageError'] ?? null;
        extract($data);
        require_once __DIR__ . '/../../views/boss/layouts/boss-layout.php';
        bossLayoutContext([
            'subscriptionAccess' => $subscriptionAccess,
            'subscriptionUsage' => $subscriptionUsage,
            'subscriptionPlans' => $subscriptionPlans,
            'upgradeModalReason' => $upgradeModalReason,
            'unreadNotificationsCount' => $unreadNotificationsCount,
            'balanceAlert' => $balanceAlert,
            'pageError' => $pageError,
        ]);
        require __DIR__ . '/../../views/boss/' . $view . '.php';
    }

    public function dashboard(): void
    {
        $stats = ['today_count'=>0,'today_volume'=>0,'active_partners'=>0,'total_partners'=>0,'commissions'=>0,'validated_count'=>0,'ceiling_alerts'=>0,'pending_cash'=>0];
        $transactions=[]; $daily=[]; $alerts=[]; $pageError=null;
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM transactions WHERE boss_id=? AND DATE(created_at)=CURDATE()");
            $stmt->execute([$this->bossId]);
            $stats['today_count'] = (int)$stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE boss_id=? AND DATE(created_at)=CURDATE() AND status='success'");
            $stmt->execute([$this->bossId]);
            $stats['today_volume'] = (int)$stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE boss_id=? AND role='partenaire' AND is_active=1");
            $stmt->execute([$this->bossId]);
            $stats['active_partners'] = (int)$stmt->fetchColumn();
            $stmt=$this->db->prepare("SELECT COUNT(*) FROM users WHERE boss_id=? AND role='partenaire'");
            $stmt->execute([$this->bossId]); $stats['total_partners']=(int)$stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount_collected),0) FROM cash_closures WHERE boss_id=? AND status<> 'validated'");
            $stmt->execute([$this->bossId]);
            $pendingCash = $stmt->fetchColumn();
            $stats['pending_cash'] = (int)$pendingCash;
            $stmt=$this->db->prepare("SELECT COALESCE(SUM(amount),0) AS total_commissions,COUNT(*) AS commission_count FROM commissions WHERE boss_id=?");
            $stmt->execute([$this->bossId]); $commissionRow=$stmt->fetch();
            $stats['commissions']=(int)($commissionRow['total_commissions'] ?? 0);
            $stmt=$this->db->prepare("SELECT COUNT(*) FROM transactions WHERE boss_id=? AND status='success'");
            $stmt->execute([$this->bossId]); $stats['validated_count']=(int)$stmt->fetchColumn();
            $stmt=$this->db->prepare("SELECT COUNT(*) FROM partner_ceilings c JOIN users u ON u.id=c.partner_id
                                      WHERE c.boss_id=? AND c.daily_limit>0 AND c.used_today*100/c.daily_limit>=80");
            $stmt->execute([$this->bossId]); $stats['ceiling_alerts']=(int)$stmt->fetchColumn();
            $transactionModel = new Transaction($this->db);
            $transactions = $transactionModel->recentForBoss($this->bossId);
            $stmt=$this->db->prepare("SELECT DATE(created_at) day,COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) volume
                                      FROM transactions WHERE boss_id=? AND created_at>=DATE_SUB(CURDATE(),INTERVAL 6 DAY)
                                      GROUP BY DATE(created_at) ORDER BY day ASC");
            $stmt->execute([$this->bossId]); $daily=$stmt->fetchAll();
            $stmt=$this->db->prepare("SELECT u.name,c.used_today,c.daily_limit
                                      FROM partner_ceilings c JOIN users u ON u.id=c.partner_id
                                      WHERE c.boss_id=? AND c.daily_limit>0
                                      AND c.used_today*100/c.daily_limit>=80
                                      ORDER BY c.used_today*100/c.daily_limit DESC LIMIT 3");
            $stmt->execute([$this->bossId]); $alerts=$stmt->fetchAll();
        } catch (Throwable $e) {
            error_log('Dashboard Boss error: '.$e->getMessage());
            $pageError = 'Certaines statistiques n’ont pas pu être chargées. Vérifiez la connexion à la base de données.';
        }
        try {
            $accountSummary=(new BossAccount($this->db))->summary($this->bossId);
        } catch (Throwable $e) {
            $accountSummary=['balance'=>0,'daily_allocated'=>0,'available_to_allocate'=>0];
            $pageError = $pageError ?: 'Impossible de charger le résumé du Compte Général.';
        }
        $this->render('dashboard', compact('stats','transactions','daily','alerts','accountSummary','pageError'));
    }

    public function subscription(): void
    {
        $subscriptionModel = new Subscription($this->db);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf(false);
            $planId = filter_var($_POST['plan_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $period = trim((string)($_POST['period'] ?? 'monthly'));
            $paymentMethod = trim((string)($_POST['payment_method'] ?? 'Wave'));
            $returnTo = (string)($_POST['return_to'] ?? '/boss/abonnement.php');
            if (!str_starts_with($returnTo, '/boss/')) {
                $returnTo = '/boss/abonnement.php';
            }

            if (!$planId) {
                bossSetFlash('error', 'Veuillez sélectionner un plan valide.');
                redirect($returnTo);
            }

            try {
                $res = $subscriptionModel->activateOrUpgrade($this->bossId, (int)$planId, $period, $paymentMethod);
                $msg = $res['action'] . ' du plan ' . $res['plan_name'] . ' réussie ! Toutes les fonctionnalités sont débloquées jusqu’au ' . formatDate($res['ends_at']) . '.';
                if ((int)$res['prorata_credit'] > 0) {
                    $msg .= ' (Crédit prorata appliqué : ' . formatMoney((int)$res['prorata_credit']) . ')';
                }
                bossSetFlash('success', $msg);
            } catch (DomainException|InvalidArgumentException $e) {
                bossSetFlash('error', $e->getMessage());
            } catch (Throwable $e) {
                error_log('Souscription Boss échouée: ' . $e->getMessage());
                bossSetFlash('error', 'Impossible de finaliser le changement de formule. Réessayez.');
            }
            redirect($returnTo);
        }

        $currentSubscription = $subscriptionModel->activeForBoss($this->bossId)
            ?? $subscriptionModel->currentForBoss($this->bossId);
        $plans = $subscriptionModel->allActivePlans();
        $usage = $subscriptionModel->usageForBoss($this->bossId);
        $welcome = ($_GET['welcome'] ?? '') === '1';
        $this->render('subscription', compact('currentSubscription', 'plans', 'usage', 'welcome'));
    }

    public function transactions(): void
    {
        if (($_GET['export']??'')==='csv') $this->requirePlanFeature('export_csv','/boss/transactions.php');
        $status = isset($_GET['status']) ? (string)$_GET['status'] : '';
        $phone = isset($_GET['phone']) ? trim((string)$_GET['phone']) : '';
        $partner = isset($_GET['partner']) ? (string)$_GET['partner'] : '';
        $operator = isset($_GET['operator']) ? (string)$_GET['operator'] : '';
        $from = isset($_GET['from']) ? (string)$_GET['from'] : '';
        $to = isset($_GET['to']) ? (string)$_GET['to'] : '';
        $transactionModel = new Transaction($this->db);
        $rows = $transactionModel->filterForBoss($this->bossId, $status, $phone, $partner, $operator, $from, $to);
        $kpi = [
            'volume' => 0,
            'success_count' => 0,
            'success_rate' => 0,
            'pending_count' => 0,
            'failed_count' => 0,
        ];
        try {
            $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM transactions WHERE boss_id=?");
            $stmt->execute([$this->bossId]);
            $kpi['volume'] = (int)$stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM transactions WHERE boss_id=?");
            $stmt->execute([$this->bossId]);
            $totalCount = (int)$stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM transactions WHERE boss_id=? AND status='success'");
            $stmt->execute([$this->bossId]);
            $kpi['success_count'] = (int)$stmt->fetchColumn();
            $kpi['success_rate'] = $totalCount > 0 ? round($kpi['success_count'] * 100 / $totalCount, 1) : 0;
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM transactions WHERE boss_id=? AND status='pending'");
            $stmt->execute([$this->bossId]);
            $kpi['pending_count'] = (int)$stmt->fetchColumn();
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM transactions WHERE boss_id=? AND status='failed'");
            $stmt->execute([$this->bossId]);
            $kpi['failed_count'] = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {}
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requirePlanFeature('export_csv','/boss/transactions.php');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="transactions.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Référence','Client','Partenaire','Offre','Opérateur','Montant','Statut','Date']);
            foreach ($rows as $row) {
                fputcsv($out, [$row['reference'],$row['client_phone'],$row['partner_name'],$row['offer_name'],$row['operator'],$row['amount'],$row['status'],$row['created_at']]);
            }
            fclose($out);
            exit;
        }
        $partners = (new Partner($this->db))->findByBoss($this->bossId);
        $this->render('transactions', compact('rows','status','phone','partner','operator','from','to','partners','kpi'));
    }

    public function newTransaction(): void
    {
        $this->requirePlanFeature('offer_catalog', '/boss/index.php');
        $stmt = $this->db->prepare(
            "SELECT o.id, o.name, o.description, o.operator, o.type, bo.sale_price AS price, o.operator_price AS cost
             FROM offers o
             JOIN boss_offers bo ON bo.offer_id=o.id AND bo.boss_id=?
             WHERE o.is_active=1 AND bo.is_active=1
             ORDER BY o.operator, bo.sort_order, o.name"
        );
        $stmt->execute([$this->bossId]);
        $offers = $stmt->fetchAll();

        $result = null;
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            if (!consume_idempotency_key($_POST['idempotency_key'] ?? null)) {
                $result = ['success' => false, 'message' => 'Cette souscription a déjà été envoyée. Consultez la liste des transactions.'];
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
                        throw new DomainException('Compte Général introuvable.');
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
                        throw new DomainException('Cette offre est introuvable ou désactivée.');
                    }

                    (new TransactionService($this->db))->assertPhoneMatchesOperator($phone, (string)$offer['operator']);

                    $salePrice = (int)$offer['price'];
                    $operatorCost = (int)$offer['cost'];
                    if ((int)$accountBalance < $operatorCost) {
                        throw new DomainException('Solde du Compte Général insuffisant pour traiter cette souscription. Rechargez votre compte.');
                    }

                    $reference = 'AG-' . date('YmdHis') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
                    $stmt = $this->db->prepare(
                        "INSERT INTO transactions
                         (reference,boss_id,partner_id,offer_id,client_phone,amount,cost,payment_method,status,operator_response,executed_at)
                         VALUES (?,?,?,?,?,?,?,?,?,?,NOW())"
                    );
                    $stmt->execute([$reference, $this->bossId, $this->bossId, $offerId, $phone, $salePrice, $operatorCost, $payment, 'success', 'BOSS_DIRECT']);
                    $transactionId = (int)$this->db->lastInsertId();

                    $account->debitForTransaction(
                        $this->bossId,
                        $this->bossId,
                        $transactionId,
                        $operatorCost,
                        'Souscription directe Agence ' . $reference
                    );

                    $this->db->commit();
                    $result = [
                        'success' => true,
                        'message' => 'Souscription directe exécutée avec succès.',
                        'transaction_id' => $transactionId,
                        'reference' => $reference,
                        'offer_name' => $offer['name'],
                        'operator' => $offer['operator'],
                        'client_phone' => $phone,
                        'amount' => $salePrice,
                        'cost' => $operatorCost,
                        'payment_method' => $payment,
                    ];
                } catch (DomainException $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    $result = ['success' => false, 'message' => $e->getMessage()];
                } catch (Throwable $e) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    error_log('Transaction directe Boss échouée: ' . $e->getMessage());
                    $result = ['success' => false, 'message' => 'La souscription n’a pas pu être exécutée. Aucun débit effectué.'];
                }
            }
            }
        }

        $accountSummary = (new BossAccount($this->db))->summary($this->bossId);
        $recentPhones = [];
        try {
            $rStmt = $this->db->prepare(
                "SELECT client_phone, MAX(id) AS last_id
                 FROM transactions
                 WHERE boss_id=? AND client_phone<>''
                 GROUP BY client_phone
                 ORDER BY last_id DESC
                 LIMIT 6"
            );
            $rStmt->execute([$this->bossId]);
            $recentPhones = array_column($rStmt->fetchAll(), 'client_phone');
        } catch (Throwable $e) {}
        $this->render('new-transaction', compact('offers', 'result', 'accountSummary', 'recentPhones'));
    }

    public function partners(): void
    {
        $search = isset($_GET['q']) ? trim((string)$_GET['q']) : '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $id = (int)($_POST['id'] ?? 0);
            $targetStatus = (string)($_POST['status_action'] ?? '');
            if (!in_array($targetStatus, ['active', 'suspended', 'disabled'], true)) {
                $active = !empty($_POST['is_active']);
                $targetStatus = $active ? 'suspended' : 'active';
            }
            $partnerModel = new Partner($this->db);
            try {
                $ok = $partnerModel->setStatus($this->bossId, $id, $targetStatus);
                if (!$ok) {
                    bossSetFlash('error', 'Partenaire introuvable ou action impossible.');
                } else {
                    bossSetFlash('success', match ($targetStatus) {
                        'active' => 'Partenaire activé.',
                        'suspended' => 'Partenaire suspendu temporairement.',
                        'disabled' => 'Partenaire désactivé définitivement.',
                    });
                }
            } catch (DomainException $e) {
                bossSetFlash('error', $e->getMessage());
            }
            redirect('/boss/partenaires/liste.php');
        }
        $partnerModel = new Partner($this->db);
        $partners = $partnerModel->findByBoss($this->bossId, $search);
        $this->render('partners/liste', compact('partners', 'search'));
    }

    public function partnerAdd(): void
    {
        $subModel = new Subscription($this->db);
        $usage = $subModel->usageForBoss($this->bossId);
        if (!empty($usage['partners_reached']) && $_SERVER['REQUEST_METHOD'] !== 'POST') {
            $_SESSION['_boss_open_upgrade_modal'] = 'Vous avez atteint la limite de ' . (int)$usage['partners_limit'] . ' partenaire(s) de votre formule actuelle. Passez à un plan supérieur pour ajouter plus de partenaires.';
        }
        $formData = [
            'name' => '',
            'email' => '',
            'phone' => '',
            'promo_code' => '',
            'daily_limit' => '50000',
            'monthly_limit' => '500000',
            'commission_rate' => '2',
            'commission_fixed_amount' => '0',
        ];
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $formData = [
                'name' => trim((string)($_POST['name'] ?? '')),
                'email' => trim((string)($_POST['email'] ?? '')),
                'phone' => trim((string)($_POST['phone'] ?? '')),
                'promo_code' => trim((string)($_POST['promo_code'] ?? '')),
                'daily_limit' => trim((string)($_POST['daily_limit'] ?? '50000')),
                'monthly_limit' => trim((string)($_POST['monthly_limit'] ?? '500000')),
                'commission_rate' => trim((string)($_POST['commission_rate'] ?? '2')),
                'commission_fixed_amount' => trim((string)($_POST['commission_fixed_amount'] ?? '0')),
            ];
            $password = (string)($_POST['password'] ?? 'Partenaire@2026');
            $dailyLimit = filter_var($formData['daily_limit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $monthlyLimit = filter_var($formData['monthly_limit'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
            $commissionRate = filter_var($formData['commission_rate'], FILTER_VALIDATE_FLOAT);
            $commissionFixed = filter_var($formData['commission_fixed_amount'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);

            if ($formData['name'] === '' || mb_strlen($formData['name']) > 100 || !filter_var($formData['email'], FILTER_VALIDATE_EMAIL)) {
                bossSetFlash('error', 'Veuillez saisir un nom complet et une adresse e-mail valide.');
            } elseif (strlen($password) < 8) {
                bossSetFlash('error', 'Le mot de passe initial doit contenir au moins 8 caractères.');
            } elseif ($dailyLimit === false || $monthlyLimit === false || $commissionRate === false || $commissionRate < 0 || $commissionRate > 100 || $commissionFixed === false) {
                bossSetFlash('error', 'Vérifiez les plafonds et les taux de commission (valeurs positives requises).');
            } else {
                try {
                    $partnerModel = new Partner($this->db);
                    $partnerId = $partnerModel->create($this->bossId, [
                        'name' => $formData['name'],
                        'email' => $formData['email'],
                        'phone' => $formData['phone'],
                        'promo_code' => $formData['promo_code'],
                        'password' => $password,
                        'daily_limit' => (int)$dailyLimit,
                        'monthly_limit' => (int)$monthlyLimit,
                        'commission_rate' => (float)$commissionRate,
                        'commission_fixed_amount' => (int)$commissionFixed,
                    ]);
                    bossSetFlash('success', 'Partenaire ajouté avec succès.');
                    redirect('/boss/partenaires/detail.php?id=' . $partnerId);
                } catch (DomainException $e) {
                    if (stripos($e->getMessage(), 'limite de partenaires') !== false) {
                        $_SESSION['_boss_open_upgrade_modal'] = $e->getMessage();
                    }
                    bossSetFlash('error', $e->getMessage());
                } catch (PDOException $e) {
                    if ($e->getCode() === '23000') {
                        bossSetFlash('error', 'Cet e-mail ou code promo est déjà utilisé par un autre compte.');
                    } else {
                        error_log('Ajout partenaire échoué: ' . $e->getMessage());
                        bossSetFlash('error', 'Impossible d’ajouter ce partenaire. Réessayez.');
                    }
                } catch (Throwable $e) {
                    error_log('Ajout partenaire erreur: ' . $e->getMessage());
                    bossSetFlash('error', 'Impossible d’ajouter ce partenaire. Vérifiez les informations.');
                }
            }
        }
        $accountSummary = (new BossAccount($this->db))->summary($this->bossId);
        $this->render('partners/ajouter', compact('accountSummary', 'formData'));
    }

    public function partnerDetail(): void
    {
        $id = filter_var($_GET['id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        if (!$id) {
            http_response_code(404);
            exit('Partenaire introuvable.');
        }
        $partnerModel = new Partner($this->db);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $action=(string)($_POST['action']??'update');
            $partner=$partnerModel->find($this->bossId,$id);
            if (!$partner) {
                http_response_code(404);
                exit('Partenaire introuvable.');
            }
            if ($action==='toggle' || $action==='status') {
                $targetStatus = (string)($_POST['status_action'] ?? ((bool)$partner['is_active'] ? 'suspended' : 'active'));
                try {
                    if (!$partnerModel->setStatus($this->bossId, $id, $targetStatus)) {
                        bossSetFlash('error', 'Le statut du partenaire n’a pas pu être modifié.');
                    } else {
                        bossSetFlash('success', match ($targetStatus) {
                            'active' => 'Compte partenaire activé.',
                            'suspended' => 'Compte partenaire suspendu temporairement.',
                            'disabled' => 'Compte partenaire désactivé définitivement.',
                            default => 'Statut mis à jour.',
                        });
                    }
                } catch (DomainException $e) {
                    bossSetFlash('error', $e->getMessage());
                }
            } elseif ($action==='reset_promo') {
                $code = $partnerModel->resetPromoCode($this->bossId, $id);
                bossSetFlash('success', 'Code promo réinitialisé : '.$code);
            } elseif ($action==='update') {
                $name=trim((string)($_POST['name']??''));
                $email=trim((string)($_POST['email']??''));
                $phone=trim((string)($_POST['phone']??''));
                $commissionRate=filter_var($_POST['commission_rate']??null,FILTER_VALIDATE_FLOAT);
                $commissionFixed=filter_var($_POST['commission_fixed_amount']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if ($name===''||strlen($name)>100||!filter_var($email,FILTER_VALIDATE_EMAIL)||strlen($email)>150
                    ||strlen($phone)>20||$commissionRate===false||$commissionRate<0||$commissionRate>100
                    ||$commissionFixed===false) {
                    bossSetFlash('error','Vérifiez les informations et les commissions (taux de 0 à 100 %, montant fixe positif ou nul).');
                } else {
                    try {
                        $updated=$partnerModel->updateInfo($this->bossId,$id,[
                            'name'=>$name,'email'=>$email,'phone'=>$phone,
                            'commission_rate'=>$commissionRate,'commission_fixed_amount'=>$commissionFixed,
                        ]);
                        bossSetFlash($updated?'success':'error',$updated?'Informations du partenaire enregistrées.':'Les informations n’ont pas pu être enregistrées.');
                    } catch (PDOException $e) {
                        if ($e->getCode()==='23000') {
                            bossSetFlash('error','Cet e-mail est déjà utilisé par un autre compte.');
                        } else {
                            error_log('Mise à jour du partenaire échouée: '.$e->getMessage());
                            bossSetFlash('error','Les informations n’ont pas pu être enregistrées.');
                        }
                    }
                }
            } else {
                bossSetFlash('error','Action inconnue.');
            }
            redirect('/boss/partenaires/detail.php?id='.$id);
        }
        $partner = $partnerModel->find($this->bossId, $id);
        $search=is_string($_GET['q']??null)?substr(trim($_GET['q']),0,100):'';
        $status=is_string($_GET['status']??null)?$_GET['status']:'';
        $operator=is_string($_GET['operator']??null)?substr($_GET['operator'],0,50):'';
        if (!$partner) {
            http_response_code(404);
            $transactions=[];
            $closures=[];
            $commissionStats=['total'=>0,'pending'=>0,'paid'=>0];
            $periodStats=['today_volume'=>0,'month_volume'=>0,'volume_30d'=>0,'successful_transactions'=>0];
        } else {
            $stmt=$this->db->prepare("SELECT
                    COALESCE(SUM(CASE WHEN status='success' AND DATE(created_at)=CURDATE() THEN amount ELSE 0 END),0) AS today_volume,
                    COALESCE(SUM(CASE WHEN status='success' AND YEAR(created_at)=YEAR(CURDATE()) AND MONTH(created_at)=MONTH(CURDATE()) THEN amount ELSE 0 END),0) AS month_volume,
                    COALESCE(SUM(CASE WHEN status='success' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY) THEN amount ELSE 0 END),0) AS volume_30d,
                    SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) AS successful_transactions
                FROM transactions WHERE boss_id=? AND partner_id=?");
            $stmt->execute([$this->bossId,$id]);
            $periodStats=$stmt->fetch()?:['today_volume'=>0,'month_volume'=>0,'volume_30d'=>0,'successful_transactions'=>0];
            $stmt=$this->db->prepare("SELECT COUNT(*) AS count,
                    COALESCE(SUM(CASE WHEN status='pending' THEN amount ELSE 0 END),0) AS pending,
                    COALESCE(SUM(CASE WHEN status='paid' THEN amount ELSE 0 END),0) AS paid,
                    COALESCE(SUM(amount),0) AS total
                FROM commissions WHERE boss_id=? AND partner_id=?");
            $stmt->execute([$this->bossId,$id]);
            $commissionStats=$stmt->fetch()?:['total'=>0,'pending'=>0,'paid'=>0];
            $historyDays=(new Subscription($this->db))->historyDaysForBoss($this->bossId);
            $commissionSql="SELECT c.amount,c.status,c.created_at,t.reference,o.name AS offer_name
                FROM commissions c LEFT JOIN transactions t ON t.id=c.transaction_id
                LEFT JOIN offers o ON o.id=t.offer_id
                WHERE c.boss_id=? AND c.partner_id=?";
            $commissionParams=[$this->bossId,$id];
            if ($historyDays>0) {
                $commissionSql.=" AND c.created_at>=?";
                $commissionParams[]=(new DateTimeImmutable('today'))->modify('-'.($historyDays-1).' days')->format('Y-m-d 00:00:00');
            }
            $commissionSql.=" ORDER BY c.created_at DESC LIMIT 100";
            $stmt=$this->db->prepare($commissionSql);
            $stmt->execute($commissionParams);
            $commissionRows=$stmt->fetchAll();
            $sql="SELECT t.*,o.name AS offer_name,o.operator,o.type AS offer_type,
                    COALESCE(c.amount,0) AS commission_amount,c.status AS commission_status
                FROM transactions t LEFT JOIN offers o ON o.id=t.offer_id
                LEFT JOIN (SELECT transaction_id,SUM(amount) AS amount,
                    CASE WHEN SUM(status='pending')>0 THEN 'pending' ELSE 'paid' END AS status
                    FROM commissions WHERE boss_id=? AND partner_id=? GROUP BY transaction_id) c ON c.transaction_id=t.id
                WHERE t.boss_id=? AND t.partner_id=?";
            $params=[$this->bossId,$id,$this->bossId,$id];
            if ($historyDays>0) {
                $sql.=" AND t.created_at>=?";
                $params[]=(new DateTimeImmutable('today'))->modify('-'.($historyDays-1).' days')->format('Y-m-d 00:00:00');
            }
            if ($search!=='') {
                $sql.=" AND (t.reference LIKE ? OR t.client_phone LIKE ? OR o.name LIKE ?)";
                array_push($params,"%$search%","%$search%","%$search%");
            }
            if (in_array($status,['success','pending','failed','cancelled'],true)) {
                $sql.=" AND t.status=?";
                $params[]=$status;
            } else {
                $status='';
            }
            if ($operator!=='') {
                $sql.=" AND o.operator=?";
                $params[]=$operator;
            }
            $sql.=" ORDER BY t.created_at DESC LIMIT 100";
            $stmt=$this->db->prepare($sql);
            $stmt->execute($params);
            $transactions=$stmt->fetchAll();
            $stmt=$this->db->prepare("SELECT operator FROM offers o JOIN transactions t ON t.offer_id=o.id
                WHERE t.boss_id=? AND t.partner_id=? GROUP BY operator ORDER BY operator");
            $stmt->execute([$this->bossId,$id]);
            $operators=$stmt->fetchAll(PDO::FETCH_COLUMN);
            $stmt=$this->db->prepare("SELECT id,period_start,period_end,total_transactions,total_amount,amount_collected,
                    status,validated_at,notes,created_at
                FROM cash_closures WHERE boss_id=? AND partner_id=? ORDER BY created_at DESC LIMIT 50");
            $stmt->execute([$this->bossId,$id]);
            $closures=$stmt->fetchAll();
        }
        $transactions=$transactions??[];
        $closures=$closures??[];
        $commissionStats=$commissionStats??['total'=>0,'pending'=>0,'paid'=>0];
        $periodStats=$periodStats??['today_volume'=>0,'month_volume'=>0,'volume_30d'=>0,'successful_transactions'=>0];
        $commissionRows=$commissionRows??[];
        $operators=$operators??[];
        $this->render('partners/detail',compact('partner','transactions','closures','commissionStats','commissionRows','periodStats','operators','search','status','operator'));
    }

    public function ceilings(): void
    {
        $this->requirePlanFeature('ceilings','/boss/index.php');
        $ceilingLevel=(string)(new Subscription($this->db))->featureValueForBoss($this->bossId,'ceilings','none');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $action = (string)($_POST['action'] ?? 'single');

            if ($action === 'distribute') {
                $budget = filter_var($_POST['budget'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                $mode = (string)($_POST['mode'] ?? 'equal');
                $multiplier = filter_var($_POST['monthly_multiplier'] ?? 10, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 31]]);
                if ($budget === false || $multiplier === false || !in_array($mode, ['equal', 'clients_weighted'], true)) {
                    bossSetFlash('error', 'Paramètres de répartition dynamique invalides.');
                    redirect('/boss/plafonds.php');
                }
                $account = new BossAccount($this->db);
                try {
                    $this->db->beginTransaction();
                    $account->ensure($this->bossId);
                    $stmt = $this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=? FOR UPDATE");
                    $stmt->execute([$this->bossId]);
                    $balance = (int)$stmt->fetchColumn();
                    if ((int)$budget > $balance) {
                        throw new DomainException('Budget refusé : le montant à répartir dépasse le solde du Compte Général (' . formatMoney($balance) . ').');
                    }

                    $stmt = $this->db->prepare(
                        "SELECT u.id, u.name,
                                (SELECT COUNT(*) FROM users cl WHERE cl.role='client' AND cl.referred_by_partner_id=u.id) AS clients_count
                         FROM users u
                         JOIN partner_ceilings c ON c.partner_id=u.id
                         WHERE u.boss_id=? AND u.role='partenaire' AND u.is_active=1
                         ORDER BY u.id ASC
                         FOR UPDATE"
                    );
                    $stmt->execute([$this->bossId]);
                    $activePartners = $stmt->fetchAll();
                    if (!$activePartners) {
                        throw new DomainException('Aucun partenaire actif disponible pour la répartition.');
                    }

                    $weights = [];
                    foreach ($activePartners as $p) {
                        $weights[] = $mode === 'clients_weighted' ? (1 + (int)$p['clients_count']) : 1;
                    }
                    $totalWeight = max(1, array_sum($weights));
                    $allocated = 0;
                    $updateStmt = $this->db->prepare("UPDATE partner_ceilings SET daily_limit=?, monthly_limit=? WHERE partner_id=? AND boss_id=?");
                    $count = count($activePartners);
                    foreach ($activePartners as $idx => $p) {
                        $dailyShare = ($idx === $count - 1)
                            ? max(0, (int)$budget - $allocated)
                            : (int)floor(((int)$budget * $weights[$idx]) / $totalWeight);
                        $allocated += $dailyShare;
                        $monthlyShare = $dailyShare * (int)$multiplier;
                        $updateStmt->execute([$dailyShare, $monthlyShare, (int)$p['id'], $this->bossId]);
                    }
                    $this->db->commit();
                    $modeLabel = $mode === 'clients_weighted' ? 'pondérée par clients associés' : 'équitable';
                    bossSetFlash('success', 'Répartition dynamique (' . $modeLabel . ') appliquée sur ' . $count . ' partenaire(s) actif(s).');
                } catch (DomainException $e) {
                    if ($this->db->inTransaction()) $this->db->rollBack();
                    bossSetFlash('error', $e->getMessage());
                } catch (Throwable $e) {
                    if ($this->db->inTransaction()) $this->db->rollBack();
                    error_log('Répartition dynamique plafonds échouée: ' . $e->getMessage());
                    bossSetFlash('error', 'La répartition dynamique a échoué. Réessayez.');
                }
                redirect('/boss/plafonds.php');
            }

            $partnerId=filter_var($_POST['partner_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $dailyLimit=filter_var($_POST['daily_limit']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            $monthlyLimit=filter_var($_POST['monthly_limit']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
            if (!$partnerId || $dailyLimit===false || $monthlyLimit===false) {
                bossSetFlash('error','Saisissez des plafonds valides.');
                redirect('/boss/plafonds.php');
            }
            $account=new BossAccount($this->db);
            try {
                $this->db->beginTransaction();
                $account->ensure($this->bossId);
                $stmt=$this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=? FOR UPDATE");
                $stmt->execute([$this->bossId]);
                $balance=$stmt->fetchColumn();
                $stmt=$this->db->prepare("SELECT partner_id FROM partner_ceilings WHERE partner_id=? AND boss_id=? FOR UPDATE");
                $stmt->execute([$partnerId,$this->bossId]);
                if ($balance===false || !$stmt->fetchColumn()) {
                    throw new DomainException('Partenaire ou Compte Général introuvable.');
                }
                $stmt=$this->db->prepare("SELECT COALESCE(SUM(daily_limit),0) FROM partner_ceilings
                    WHERE boss_id=? AND partner_id<>?");
                $stmt->execute([$this->bossId,$partnerId]);
                $otherAllocations=(int)$stmt->fetchColumn();
                if ($otherAllocations+$dailyLimit>(int)$balance) {
                    throw new DomainException('Plafond refusé : le total alloué dépasserait le solde du Compte Général.');
                }
                $stmt=$this->db->prepare("UPDATE partner_ceilings SET daily_limit=?,monthly_limit=? WHERE partner_id=? AND boss_id=?");
                $stmt->execute([$dailyLimit,$monthlyLimit,$partnerId,$this->bossId]);
                $this->db->commit();
                bossSetFlash('success','Plafonds mis à jour dans la limite du solde disponible.');
            } catch (DomainException $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                bossSetFlash('error',$e->getMessage());
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                error_log('Mise à jour des plafonds annulée: '.$e->getMessage());
                bossSetFlash('error','Les plafonds n’ont pas été modifiés. Réessayez.');
            }
            redirect('/boss/plafonds.php');
        }
        if (isset($_GET['reset'])) {
            if ($ceilingLevel!=='advanced') {
                bossSetFlash('error','La réinitialisation manuelle des compteurs est réservée aux plans avancés.');
                redirect('/boss/plafonds.php');
            }
            $this->requireWritableSubscription();
            (new CeilingService($this->db))->resetExpiredCounters();
            bossSetFlash('success','Compteurs réinitialisés.');
            redirect('/boss/plafonds.php');
        }
        $rows = (new Ceiling($this->db))->forBoss($this->bossId);
        $accountSummary=(new BossAccount($this->db))->summary($this->bossId);
        $this->render('ceilings', compact('rows','accountSummary'));
    }

    public function generalAccount(): void
    {
        $this->requirePlanFeature('account_float','/boss/index.php');
        $account=new BossAccount($this->db);
        if (($_SERVER['REQUEST_METHOD']??'GET')==='POST') {
            $this->validateCsrf();
            if (!consume_idempotency_key($_POST['idempotency_key'] ?? null)) {
                bossSetFlash('error', 'Cette recharge a déjà été enregistrée.');
                redirect('/boss/compte-general.php');
            }
            $amount=filter_var($_POST['amount']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $paymentMethod=(string)($_POST['payment_method']??'');
            $note=trim((string)($_POST['note']??''));
            if ($amount===false || strlen($note)>255) {
                bossSetFlash('error','Le montant doit être supérieur à zéro et la note ne doit pas dépasser 255 caractères.');
                redirect('/boss/compte-general.php');
            }
            try {
                $account->recharge($this->bossId,$amount,$paymentMethod,$note);
                bossSetFlash('success','Recharge enregistrée et ajoutée à l’historique du Compte Général.');
            } catch (InvalidArgumentException $e) {
                bossSetFlash('error',$e->getMessage());
            } catch (Throwable $e) {
                error_log('Recharge du Compte Général annulée: '.$e->getMessage());
                bossSetFlash('error','La recharge n’a pas été enregistrée. Réessayez.');
            }
            redirect('/boss/compte-general.php');
        }
        $accountSummary=$account->summary($this->bossId);
        $movements=$account->movements($this->bossId);
        $this->render('general-account',compact('accountSummary','movements'));
    }

    public function offers(): void
    {
        $this->requirePlanFeature('offer_catalog','/boss/index.php');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $offerModel = new Offer($this->db);
            $id=filter_var($_POST['offer_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $offer=$id ? $offerModel->findForBoss($this->bossId,$id) : null;
            if (!$offer) {
                bossSetFlash('error','Offre globale introuvable.');
                redirect('/boss/offres.php');
            }
            if (($_POST['action']??'')==='toggle') {
                $enable=!(bool)$offer['is_active'];
                if ($enable && !(bool)$offer['global_is_active']) {
                    bossSetFlash('error','Cette offre est désactivée par le Super Admin et ne peut pas être activée.');
                    redirect('/boss/offres.php');
                }
                if (!$offerModel->setBossOfferActive($this->bossId,$id,$enable)) {
                    bossSetFlash('error','La disponibilité de l’offre n’a pas pu être modifiée.');
                    redirect('/boss/offres.php');
                }
                bossSetFlash('success',$enable?'Offre activée pour vos partenaires.':'Offre désactivée pour vos partenaires.');
            } else {
                $salePrice=filter_var($_POST['sale_price']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                $sortOrder=filter_var($_POST['sort_order']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>0]]);
                if ($salePrice===false || $sortOrder===false) {
                    bossSetFlash('error','Le prix de vente et l’ordre doivent être des nombres positifs ou nuls.');
                    redirect('/boss/offres.php');
                }
                if (!$offerModel->configureForBoss($this->bossId,$id,$salePrice,$sortOrder)) {
                    bossSetFlash('error','Le prix n’a pas été enregistré. Vérifiez que l’offre est active dans le catalogue global.');
                    redirect('/boss/offres.php');
                }
                bossSetFlash('success','Prix de vente et ordre d’affichage enregistrés.');
            }
            redirect('/boss/offres.php');
        }
        $rows = (new Offer($this->db))->forBoss($this->bossId);
        $stmt=$this->db->prepare("SELECT COUNT(*) AS partner_count,
                    COALESCE(AVG(commission_rate),0) AS average_commission_rate,
                    COALESCE(AVG(commission_fixed_amount),0) AS average_fixed_commission
                FROM users WHERE boss_id=? AND role='partenaire' AND is_active=1");
        $stmt->execute([$this->bossId]);
        $partnerStats=$stmt->fetch() ?: ['partner_count'=>0,'average_commission_rate'=>0,'average_fixed_commission'=>0];
        foreach ($rows as &$offerRow) {
            $offerRow['partner_commission']=(int)round((int)$offerRow['sale_price']*(float)$partnerStats['average_commission_rate']/100+(float)$partnerStats['average_fixed_commission']);
            $offerRow['platform_margin']=(int)$offerRow['sale_price']-(int)$offerRow['operator_price'];
            $offerRow['platform_margin_rate']=(int)$offerRow['sale_price']>0
                ? round($offerRow['platform_margin']*100/(int)$offerRow['sale_price'],2) : 0;
        }
        unset($offerRow);
        $activeOffers=count(array_filter($rows,static fn(array $offerRow): bool=>(bool)$offerRow['is_active']));
        $volume30d=array_sum(array_column($rows,'volume'));
        $sales30d=array_sum(array_column($rows,'sales'));
        $marginAverage=0;
        if ($rows) $marginAverage=array_sum(array_column($rows,'platform_margin'))/count($rows);

        $search=is_string($_GET['q']??null) ? trim($_GET['q']) : '';
        $operatorFilter=is_string($_GET['operator']??null) ? trim($_GET['operator']) : '';
        $statusFilter=is_string($_GET['status']??null) && in_array($_GET['status'],['all','active','paused'],true) ? $_GET['status'] : 'all';
        $typeFilter=is_string($_GET['type']??null) && in_array($_GET['type'],['all','data','voix','unites','mixte'],true) ? $_GET['type'] : 'all';
        $categories=['all'=>count($rows),'data'=>0,'voix'=>0,'unites'=>0,'mixte'=>0];
        foreach ($rows as $offerRow) $categories[$offerRow['type']] = ($categories[$offerRow['type']]??0)+1;
        $operators=array_values(array_unique(array_column($rows,'operator')));
        $filteredRows=array_values(array_filter($rows,static function(array $offerRow) use ($search,$operatorFilter,$statusFilter,$typeFilter):bool {
            $matchesSearch=$search==='' || stripos($offerRow['name'],$search)!==false || stripos($offerRow['operator'],$search)!==false || stripos((string)($offerRow['description']??''),$search)!==false;
            $matchesOperator=$operatorFilter==='' || $offerRow['operator']===$operatorFilter;
            $matchesStatus=$statusFilter==='all' || ($statusFilter==='active' && (bool)$offerRow['is_active']) || ($statusFilter==='paused' && !(bool)$offerRow['is_active']);
            $matchesType=$typeFilter==='all' || $offerRow['type']===$typeFilter;
            return $matchesSearch && $matchesOperator && $matchesStatus && $matchesType;
        }));
        $topOffers=$rows;
        usort($topOffers,static fn(array $left,array $right):int=>(int)$right['sales']<=>(int)$left['sales']);
        $topOffers=array_slice(array_values(array_filter($topOffers,static fn(array $offerRow):bool=>(int)$offerRow['sales']>0)),0,5);

        if (($_GET['export']??'')==='csv') {
            $this->requirePlanFeature('export_csv','/boss/offres.php');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="catalogue-offres.csv"');
            $out=fopen('php://output','w');
            fputcsv($out,['Offre','Opérateur','Type','Prix opérateur','Prix de vente Boss','Commission partenaire estimée','Marge unitaire (vente - opérateur)','Ventes réussies (30 jours)','Volume (30 jours)','Actif pour les partenaires'],',','"','');
            foreach ($filteredRows as $offerRow) {
                fputcsv($out,[$offerRow['name'],$offerRow['operator'],$offerRow['type'],$offerRow['operator_price'],$offerRow['sale_price'],$offerRow['partner_commission'],$offerRow['platform_margin'],$offerRow['sales'],$offerRow['volume'],$offerRow['is_active']?'Oui':'Non'],',','"','');
            }
            fclose($out);
            exit;
        }
        $this->render('offers', compact('rows','filteredRows','operators','categories','activeOffers','volume30d','sales30d','marginAverage','partnerStats','topOffers','search','operatorFilter','statusFilter','typeFilter'));
    }

    public function cash(): void
    {
        $this->requirePlanFeature('cash_management','/boss/index.php');
        $cashLevel=(string)(new Subscription($this->db))->featureValueForBoss($this->bossId,'cash_management','none');
        $cashModel = new Cash($this->db);
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            if (isset($_POST['validate_all'])) {
                if ($cashLevel!=='advanced') {
                    bossSetFlash('error','La validation groupée est réservée aux plans avec caisse avancée.');
                    redirect('/boss/caisse.php');
                }
                $count = $cashModel->validateAllConforming($this->bossId);
                bossSetFlash('success', $count.' caisse(s) conforme(s) validée(s).');
            } elseif (isset($_POST['late'])) {
                $marked = $cashModel->markLate($this->bossId, (int)$_POST['id']);
                bossSetFlash($marked ? 'success' : 'error', $marked ? 'Caisse marquée en retard.' : 'Impossible de marquer en retard une caisse déjà validée ou introuvable.');
            } else {
                $validated = $cashModel->validate($this->bossId, (int)$_POST['id'], trim((string)($_POST['notes'] ?? '')));
                bossSetFlash($validated ? 'success' : 'error', $validated ? 'Caisse validée.' : 'Cette caisse a déjà été validée ou est introuvable.');
            }
            redirect('/boss/caisse.php');
        }
        $rows = $cashModel->forBoss($this->bossId);
        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requirePlanFeature('export_csv','/boss/caisse.php');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="caisses.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID','Partenaire','Période début','Période fin','Transactions','Montant total','Montant collecté','Écart','Statut','Notes']);
            foreach ($rows as $row) {
                $difference=(int)$row['total_amount']-(int)$row['amount_collected'];
                fputcsv($out, [$row['id'],$row['partner_name'],$row['period_start'],$row['period_end'],$row['total_transactions'],$row['total_amount'],$row['amount_collected'],$difference,$row['status'],$row['notes']]);
            }
            fclose($out);
            exit;
        }
        $this->render('cash', compact('rows'));
    }

    public function commissions(): void
    {
        $this->requirePlanFeature('commissions','/boss/index.php');
        $commissionLevel=(string)(new Subscription($this->db))->featureValueForBoss($this->bossId,'commissions','none');
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            if (isset($_POST['calculate'])) {
                if ($commissionLevel!=='advanced') {
                    bossSetFlash('error','Le calcul groupé des commissions manquantes est réservé aux plans avancés.');
                    redirect('/boss/commissions.php');
                }
                $stmt=$this->db->prepare("SELECT id FROM transactions WHERE boss_id=? AND status='success' AND partner_id<>boss_id
                                          AND NOT EXISTS (SELECT 1 FROM commissions c WHERE c.transaction_id=transactions.id)");
                $stmt->execute([$this->bossId]);
                $service=new TransactionService($this->db);
                $count=0;
                foreach ($stmt->fetchAll() as $transaction) {
                    if ($service->generateCommission((int)$transaction['id'])) $count++;
                }
                bossSetFlash('success',$count.' commission(s) calculée(s).');
                redirect('/boss/commissions.php');
            } elseif (isset($_POST['pay_all'])) {
                $stmt = $this->db->prepare("UPDATE commissions SET status='paid', paid_at=NOW() WHERE boss_id=? AND status='pending'");
                $stmt->execute([$this->bossId]);
                $paidCount = $stmt->rowCount();
                bossSetFlash('success', $paidCount . ' commission(s) en attente marquée(s) comme payées.');
                redirect('/boss/commissions.php');
            }
            $commId = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$commId) {
                bossSetFlash('error', 'Commission invalide.');
                redirect('/boss/commissions.php');
            }
            $stmt = $this->db->prepare("UPDATE commissions SET status='paid',paid_at=NOW() WHERE id=? AND boss_id=?");
            $stmt->execute([$commId, $this->bossId]);
            bossSetFlash('success', 'Commission marquée comme payée.');
            redirect('/boss/commissions.php');
        }

        $statusFilter = isset($_GET['status']) && in_array($_GET['status'], ['pending', 'paid'], true) ? (string)$_GET['status'] : '';
        $partnerFilter = filter_var($_GET['partner'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: '';

        $summary = ['total' => 0, 'pending' => 0, 'paid' => 0, 'month' => 0];
        $rows = [];
        $partnerPromoStats = [];
        $partners = [];
        $pageError = null;
        try {
            $stmt = $this->db->prepare(
                "SELECT COALESCE(SUM(amount),0) AS total,
                        COALESCE(SUM(CASE WHEN status='pending' THEN amount ELSE 0 END),0) AS pending,
                        COALESCE(SUM(CASE WHEN status='paid' THEN amount ELSE 0 END),0) AS paid,
                        COALESCE(SUM(CASE WHEN MONTH(created_at)=MONTH(CURDATE()) AND YEAR(created_at)=YEAR(CURDATE()) THEN amount ELSE 0 END),0) AS month
                 FROM commissions WHERE boss_id=?"
            );
            $stmt->execute([$this->bossId]);
            $summary = $stmt->fetch() ?: $summary;

            $sql = "SELECT c.*, u.name AS partner_name, t.reference, t.client_phone, t.amount AS transaction_amount, o.name AS offer_name
                    FROM commissions c
                    JOIN users u ON u.id=c.partner_id
                    LEFT JOIN transactions t ON t.id=c.transaction_id
                    LEFT JOIN offers o ON o.id=t.offer_id
                    WHERE c.boss_id=?";
            $params = [$this->bossId];
            if ($statusFilter !== '') {
                $sql .= " AND c.status=?";
                $params[] = $statusFilter;
            }
            if ($partnerFilter !== '') {
                $sql .= " AND c.partner_id=?";
                $params[] = (int)$partnerFilter;
            }
            $sql .= " ORDER BY c.created_at DESC LIMIT 200";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            $stmt = $this->db->prepare(
                "SELECT u.id, u.name, u.promo_code, u.commission_rate, u.commission_fixed_amount, u.is_active,
                        (SELECT COUNT(*) FROM users cl WHERE cl.role='client' AND cl.referred_by_partner_id=u.id) AS clients_count,
                        (SELECT COALESCE(SUM(cm.amount),0) FROM commissions cm WHERE cm.partner_id=u.id) AS total_commissions,
                        (SELECT COALESCE(SUM(cm.amount),0) FROM commissions cm WHERE cm.partner_id=u.id AND cm.status='pending') AS pending_commissions
                 FROM users u
                 WHERE u.boss_id=? AND u.role='partenaire'
                 ORDER BY clients_count DESC, total_commissions DESC"
            );
            $stmt->execute([$this->bossId]);
            $partnerPromoStats = $stmt->fetchAll();
            $partners = (new Partner($this->db))->findByBoss($this->bossId);
        } catch (Throwable $e) {
            error_log('Commissions Boss error: ' . $e->getMessage());
            $pageError = 'Impossible de charger la liste des commissions.';
        }

        $this->render('commissions', compact('rows', 'summary', 'partnerPromoStats', 'partners', 'statusFilter', 'partnerFilter', 'pageError'));
    }

    public function statistics(): void
    {
        $this->requirePlanFeature('statistics','/boss/index.php');
        $statisticsLevel=(string)(new Subscription($this->db))->featureValueForBoss($this->bossId,'statistics','none');
        $period = isset($_GET['period']) ? (string)$_GET['period'] : 'month';
        if ($period==='custom'&&$statisticsLevel!=='advanced') $period='month';
        $today = new DateTimeImmutable('today');
        if ($period === '7days') {
            $from = $today->modify('-6 days');
            $to = $today;
        } elseif ($period === 'custom') {
            $fromInput = (string)($_GET['from'] ?? '');
            $toInput = (string)($_GET['to'] ?? '');
            $from = $this->parseStatisticsDate($fromInput) ?? $today->modify('first day of this month');
            $to = $this->parseStatisticsDate($toInput) ?? $today;
            if ($from > $to) [$from, $to] = [$to, $from];
        } else {
            $period = 'month';
            $from = $today->modify('first day of this month');
            $to = $today;
        }
        $historyDays=(new Subscription($this->db))->historyDaysForBoss($this->bossId);
        if ($historyDays>0) {
            $minimumDate=$today->modify('-'.($historyDays-1).' days');
            if ($to<$minimumDate) $to=$minimumDate;
            if ($from<$minimumDate) $from=$minimumDate;
            if ($from>$to) $from=$to;
        }

        $fromDate = $from->format('Y-m-d');
        $toDate = $to->format('Y-m-d');
        $days = max(1, (int)$from->diff($to)->days + 1);
        $previousFrom = $from->modify('-'.$days.' days')->format('Y-m-d');
        $previousTo = $from->modify('-1 day')->format('Y-m-d');
        $stmt = $this->db->prepare("SELECT
                COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) AS volume,
                COUNT(*) AS transaction_count,
                SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) AS success_count
            FROM transactions WHERE boss_id=? AND DATE(created_at) BETWEEN ? AND ?");
        $stmt->execute([$this->bossId, $fromDate, $toDate]);
        $kpis = $stmt->fetch() ?: ['volume'=>0,'transaction_count'=>0,'success_count'=>0];
        $stmt->execute([$this->bossId, $previousFrom, $previousTo]);
        $previousKpis = $stmt->fetch() ?: ['volume'=>0,'transaction_count'=>0,'success_count'=>0];
        $stmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM commissions
                                    WHERE boss_id=? AND DATE(created_at) BETWEEN ? AND ?");
        $stmt->execute([$this->bossId, $fromDate, $toDate]);
        $kpis['commissions'] = (int)$stmt->fetchColumn();
        $totalTransactions = (int)$kpis['transaction_count'];
        $kpis['success_rate'] = $totalTransactions > 0 ? round((int)$kpis['success_count'] * 100 / $totalTransactions, 1) : 0;
        $previousVolume = (int)$previousKpis['volume'];
        $kpis['volume_change'] = $previousVolume > 0 ? round(((int)$kpis['volume'] - $previousVolume) * 100 / $previousVolume, 1) : null;
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE boss_id=? AND role='partenaire' AND is_active=1");
        $stmt->execute([$this->bossId]);
        $kpis['active_partners'] = (int)$stmt->fetchColumn();
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE boss_id=? AND role='partenaire'");
        $stmt->execute([$this->bossId]);
        $kpis['total_partners'] = (int)$stmt->fetchColumn();

        $stmt = $this->db->prepare("SELECT DATE(created_at) AS day,
                COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) AS volume,
                SUM(CASE WHEN status='success' THEN 1 ELSE 0 END) AS success_count,
                COUNT(*) AS transaction_count
            FROM transactions WHERE boss_id=? AND DATE(created_at) BETWEEN ? AND ?
            GROUP BY DATE(created_at) ORDER BY day");
        $stmt->execute([$this->bossId, $fromDate, $toDate]);
        $daily = $stmt->fetchAll();

        $stmt = $this->db->prepare("SELECT COALESCE(NULLIF(payment_method,''),'Non précisé') AS channel,
                COUNT(*) AS transaction_count,
                COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) AS volume
            FROM transactions WHERE boss_id=? AND DATE(created_at) BETWEEN ? AND ?
            GROUP BY COALESCE(NULLIF(payment_method,''),'Non précisé')
            ORDER BY volume DESC");
        $stmt->execute([$this->bossId, $fromDate, $toDate]);
        $operators = $stmt->fetchAll();

        $stmt = $this->db->prepare("SELECT u.id,u.name,COUNT(t.id) AS transaction_count,
                SUM(CASE WHEN t.status='success' THEN 1 ELSE 0 END) AS success_count,
                COALESCE(SUM(CASE WHEN t.status='success' THEN t.amount ELSE 0 END),0) AS volume
            FROM users u LEFT JOIN transactions t ON t.partner_id=u.id AND t.boss_id=? AND DATE(t.created_at) BETWEEN ? AND ?
            WHERE u.boss_id=? AND u.role='partenaire'
            GROUP BY u.id,u.name ORDER BY volume DESC LIMIT 10");
        $stmt->execute([$this->bossId, $fromDate, $toDate, $this->bossId]);
        $partners = $stmt->fetchAll();
        foreach ($partners as &$partnerRow) {
            $partnerRow['success_rate'] = (int)$partnerRow['transaction_count'] > 0
                ? round((int)$partnerRow['success_count'] * 100 / (int)$partnerRow['transaction_count'], 1) : 0;
        }
        unset($partnerRow);

        $stmt = $this->db->prepare("SELECT HOUR(created_at) AS hour,
                COUNT(*) AS transaction_count,
                COALESCE(SUM(CASE WHEN status='success' THEN amount ELSE 0 END),0) AS volume
            FROM transactions WHERE boss_id=? AND DATE(created_at) BETWEEN ? AND ?
            GROUP BY HOUR(created_at) ORDER BY volume DESC LIMIT 3");
        $stmt->execute([$this->bossId, $fromDate, $toDate]);
        $peakHours = $stmt->fetchAll();

        if (isset($_GET['export']) && $_GET['export'] === 'csv') {
            $this->requirePlanFeature('export_csv','/boss/statistiques.php');
            header('Content-Type: text/csv; charset=utf-8');
            header('Content-Disposition: attachment; filename="rapport-statistiques.csv"');
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Indicateur','Période','Volume FCFA','Transactions','Réussite %'], ',', '"', '');
            foreach ($daily as $dayRow) {
                $rate = (int)$dayRow['transaction_count'] > 0
                    ? round((int)$dayRow['success_count'] * 100 / (int)$dayRow['transaction_count'], 1) : 0;
                fputcsv($out, ['Jour '.$dayRow['day'], $fromDate.' - '.$toDate, $dayRow['volume'], $dayRow['transaction_count'], $rate], ',', '"', '');
            }
            foreach ($operators as $channel) {
                fputcsv($out, ['Paiement '.$channel['channel'], $fromDate.' - '.$toDate, $channel['volume'], $channel['transaction_count'], ''], ',', '"', '');
            }
            foreach ($partners as $partnerRow) {
                fputcsv($out, ['Partenaire '.$partnerRow['name'], $fromDate.' - '.$toDate, $partnerRow['volume'], $partnerRow['transaction_count'], $partnerRow['success_rate']], ',', '"', '');
            }
            fclose($out);
            exit;
        }

        $chart = [];
        $numberOfBuckets = min(7, $days);
        for ($i = 0; $i < $numberOfBuckets; $i++) {
            $chart[] = ['label'=>'', 'volume'=>0, 'transactions'=>0];
        }
        foreach ($daily as $dailyRow) {
            $offset = (int)$from->diff(new DateTimeImmutable((string)$dailyRow['day']))->days;
            $bucket = min($numberOfBuckets - 1, (int)floor($offset * $numberOfBuckets / $days));
            $chart[$bucket]['volume'] += (int)$dailyRow['volume'];
            $chart[$bucket]['transactions'] += (int)$dailyRow['transaction_count'];
        }
        foreach ($chart as $index => &$bucketRow) {
            $bucketStart = $from->modify('+'.(int)floor($index * $days / $numberOfBuckets).' days');
            $bucketEnd = $from->modify('+'.((int)floor(($index + 1) * $days / $numberOfBuckets) - 1).' days');
            $bucketRow['label'] = $bucketStart->format('d/m').($bucketStart->format('d/m') === $bucketEnd->format('d/m') ? '' : '–'.$bucketEnd->format('d/m'));
        }
        unset($bucketRow);

        $this->render('statistics', compact('kpis','previousKpis','operators','partners','daily','chart','peakHours','period','fromDate','toDate','statisticsLevel'));
    }

    private function parseStatisticsDate(string $value): ?DateTimeImmutable
    {
        $date = DateTimeImmutable::createFromFormat('!Y-m-d', $value);
        $errors = DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $date->format('Y-m-d') !== $value) {
            return null;
        }
        return $date;
    }

    public function settings(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $this->validateCsrf();
            $name = trim((string)($_POST['name'] ?? ''));
            $email = trim((string)($_POST['email'] ?? ''));
            $phone = trim((string)($_POST['phone'] ?? ''));
            $password = (string)($_POST['password'] ?? '');
            $passwordConfirmation = (string)($_POST['password_confirmation'] ?? '');
            if ($name === '' || strlen($name) > 100 || $email === '' || strlen($email) > 150) {
                bossSetFlash('error', 'Vérifiez le nom et l’identifiant de connexion du compte.');
                redirect('/boss/parametres.php');
            }
            if ($password !== '' && (strlen($password) < 8 || $password !== $passwordConfirmation)) {
                bossSetFlash('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères et les deux saisies doivent correspondre.');
                redirect('/boss/parametres.php');
            }
            try {
                $updated = (new User($this->db))->updateProfile($this->bossId, [
                    'name' => $name,
                    'email' => $email,
                    'phone' => $phone,
                    'password' => $password,
                ]);
            } catch (PDOException $exception) {
                if ($exception->getCode() === '23000') {
                    bossSetFlash('error', 'Cette adresse e-mail est déjà utilisée par un autre compte.');
                    redirect('/boss/parametres.php');
                }
                throw $exception;
            }
            if (!$updated) {
                bossSetFlash('error', 'Les paramètres du compte n’ont pas pu être enregistrés.');
                redirect('/boss/parametres.php');
            }
            $_SESSION['user_name'] = $name;
            bossSetFlash('success', 'Les paramètres du compte ont été enregistrés.');
            redirect('/boss/parametres.php');
        }
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id=?");
        $stmt->execute([$this->bossId]);
        $profile = $stmt->fetch();
        $subscription = (new Subscription($this->db))->currentForBoss($this->bossId);
        $this->render('settings', compact('profile','subscription'));
    }

    public function transactionDetail(): void
    {
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!$id) {
            bossSetFlash('error', 'Identifiant de transaction invalide.');
            redirect('/boss/transactions.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf();
            $newStatus = (string)($_POST['new_status'] ?? '');
            if (!in_array($newStatus, ['success', 'failed'], true)) {
                bossSetFlash('error', 'Statut cible invalide.');
                redirect('/boss/transaction-detail.php?id=' . $id);
            }
            try {
                $this->db->beginTransaction();
                $stmt = $this->db->prepare("SELECT * FROM transactions WHERE id=? AND boss_id=? FOR UPDATE");
                $stmt->execute([$id, $this->bossId]);
                $tx = $stmt->fetch();
                if (!$tx) {
                    throw new DomainException('Transaction introuvable.');
                }
                if ($tx['status'] !== 'pending') {
                    throw new DomainException('Seules les transactions en attente peuvent être résolues manuellement.');
                }
                $debStmt = $this->db->prepare("SELECT COALESCE(SUM(amount),0) FROM account_movements WHERE transaction_id=? AND type='debit'");
                $debStmt->execute([$id]);
                $alreadyDebited = (int)$debStmt->fetchColumn();
                $cost = (int)($tx['cost'] ?? 0);
                $account = new BossAccount($this->db);
                $account->ensure($this->bossId);
                $actorPartnerId = !empty($tx['partner_id']) ? (int)$tx['partner_id'] : $this->bossId;

                if ($newStatus === 'success' && $alreadyDebited === 0 && $cost > 0) {
                    $balStmt = $this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=? FOR UPDATE");
                    $balStmt->execute([$this->bossId]);
                    $account->debitForTransaction(
                        $this->bossId,
                        $actorPartnerId,
                        $id,
                        $cost,
                        'Débit validation manuelle ' . (string)$tx['reference']
                    );
                } elseif ($newStatus === 'failed' && $alreadyDebited > 0) {
                    $balStmt = $this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=? FOR UPDATE");
                    $balStmt->execute([$this->bossId]);
                    $account->creditAdjustmentForTransaction(
                        $this->bossId,
                        $actorPartnerId,
                        $id,
                        $alreadyDebited,
                        'Remboursement débit suite échec manuel ' . (string)$tx['reference']
                    );
                }

                $stmt = $this->db->prepare("UPDATE transactions SET status=?, executed_at=NOW() WHERE id=?");
                $stmt->execute([$newStatus, $id]);
                if ($newStatus === 'success') {
                    (new TransactionService($this->db))->generateCommission($id);
                }
                $this->db->commit();
                bossSetFlash('success', 'Transaction mise à jour : ' . ($newStatus === 'success' ? 'Réussie' : 'Échouée') . '.');
            } catch (DomainException $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                bossSetFlash('error', $e->getMessage());
            } catch (Throwable $e) {
                if ($this->db->inTransaction()) $this->db->rollBack();
                error_log('Résolution transaction Boss échouée: ' . $e->getMessage());
                bossSetFlash('error', 'Impossible de mettre à jour le statut de la transaction.');
            }
            redirect('/boss/transaction-detail.php?id=' . $id);
        }

        $stmt = $this->db->prepare(
            "SELECT t.*, u.name AS partner_name, u.email AS partner_email, u.phone AS partner_phone,
                    o.name AS offer_name, o.operator, o.type AS offer_type,
                    COALESCE((SELECT SUM(c.amount) FROM commissions c WHERE c.transaction_id=t.id),0) AS commission_amount,
                    (SELECT c.status FROM commissions c WHERE c.transaction_id=t.id ORDER BY c.id DESC LIMIT 1) AS commission_status
             FROM transactions t
             LEFT JOIN users u ON u.id=t.partner_id
             LEFT JOIN offers o ON o.id=t.offer_id
             WHERE t.id=? AND t.boss_id=?
             LIMIT 1"
        );
        $stmt->execute([$id, $this->bossId]);
        $transaction = $stmt->fetch() ?: null;
        if (!$transaction) {
            http_response_code(404);
        }
        $this->render('transaction-detail', compact('transaction'));
    }

    public function clients(): void
    {
        $this->requirePlanFeature('client_platform', '/boss/abonnement.php');
        $search = trim((string)($_GET['q'] ?? ''));
        $partnerFilter = filter_var($_GET['partner'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: '';
        $rows = [];
        $partners = [];
        $kpis = ['total' => 0, 'referred' => 0, 'volume' => 0];
        $pageError = null;

        try {
            $sql = "SELECT u.id, u.name, u.email, u.phone, u.created_at, u.is_active, u.referred_by_partner_id,
                           p.name AS partner_name, p.promo_code AS partner_promo_code,
                           (SELECT COUNT(*) FROM transactions t WHERE t.boss_id=? AND t.client_phone=u.phone) AS transaction_count,
                           (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.boss_id=? AND t.client_phone=u.phone AND t.status='success') AS volume
                    FROM users u
                    LEFT JOIN users p ON p.id=u.referred_by_partner_id
                    WHERE u.role='client' AND u.boss_id=?";
            $params = [$this->bossId, $this->bossId, $this->bossId];
            if ($search !== '') {
                $sql .= " AND (u.name LIKE ? OR u.phone LIKE ? OR u.email LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            if ($partnerFilter !== '') {
                $sql .= " AND u.referred_by_partner_id=?";
                $params[] = (int)$partnerFilter;
            }
            $sql .= " ORDER BY u.created_at DESC LIMIT 200";
            $stmt = $this->db->prepare($sql);
            $stmt->execute($params);
            $rows = $stmt->fetchAll();

            foreach ($rows as $r) {
                $kpis['total']++;
                if (!empty($r['referred_by_partner_id'])) $kpis['referred']++;
                $kpis['volume'] += (int)$r['volume'];
            }
            $partners = (new Partner($this->db))->findByBoss($this->bossId);
        } catch (Throwable $e) {
            error_log('Clients Boss error: ' . $e->getMessage());
            $pageError = 'Impossible de charger la liste des clients.';
        }

        $this->render('clients', compact('rows', 'partners', 'kpis', 'search', 'partnerFilter', 'pageError'));
    }

    public function notifications(): void
    {
        $items = $this->buildNotifications();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->validateCsrf(false);
            $seenIds = Session::get('boss_seen_notifications', []);
            if (!is_array($seenIds)) {
                $seenIds = [];
            }
            if (isset($_POST['mark_all_read'])) {
                foreach ($items as $item) {
                    $seenIds[$item['id']] = true;
                }
                Session::set('boss_seen_notifications', $seenIds);
                bossSetFlash('success', 'Toutes les alertes ont été marquées comme lues.');
            }
            redirect('/boss/notifications.php');
        }

        $this->render('notifications', compact('items'));
    }

    public function clientReports(): void
    {
        if ($_SERVER['REQUEST_METHOD']==='POST') {
            $this->validateCsrf(false);
            $reportId=filter_var($_POST['report_id']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $status=(string)($_POST['status']??'');
            $resolution=trim((string)($_POST['resolution_note']??''));
            if (!$reportId||!in_array($status,['in_review','resolved','rejected'],true)||mb_strlen($resolution)>1000
                ||(in_array($status,['resolved','rejected'],true)&&$resolution==='')) {
                bossSetFlash('error','Vérifiez le statut et la note de résolution (obligatoire pour clôturer).');
                redirect('/boss/reclamations.php');
            }
            $stmt=$this->db->prepare("UPDATE client_transaction_reports SET status=?,resolution_note=?
                WHERE id=? AND boss_id=? AND status IN ('open','in_review')");
            $stmt->execute([$status,$resolution!==''?$resolution:null,$reportId,$this->bossId]);
            if (!$stmt->rowCount()) {
                bossSetFlash('error','Signalement introuvable, déjà clôturé ou inchangé.');
            } else {
                bossSetFlash('success','Le signalement a été mis à jour.');
            }
            redirect('/boss/reclamations.php');
        }

        $stmt=$this->db->prepare("SELECT r.*,c.name AS client_name,c.phone AS client_phone,
                t.reference,t.client_phone AS recipient_phone,t.amount,t.status AS transaction_status,t.created_at AS transaction_date,
                o.name AS offer_name,o.operator
            FROM client_transaction_reports r
            JOIN users c ON c.id=r.client_id AND c.role='client'
            JOIN transactions t ON t.id=r.transaction_id
            LEFT JOIN offers o ON o.id=t.offer_id
            WHERE r.boss_id=?
            ORDER BY CASE r.status WHEN 'open' THEN 0 WHEN 'in_review' THEN 1 ELSE 2 END,r.created_at DESC");
        $stmt->execute([$this->bossId]);
        $reports=$stmt->fetchAll();
        $this->render('client-reports',compact('reports'));
    }

    private function buildNotifications(): array
    {
        $seenIds = Session::get('boss_seen_notifications', []);
        if (!is_array($seenIds)) {
            $seenIds = [];
        }
        $items = [];

        try {
            $stmt=$this->db->prepare("SELECT COUNT(*) FROM client_transaction_reports
                WHERE boss_id=? AND status IN ('open','in_review')");
            $stmt->execute([$this->bossId]);
            $openClientReports=(int)$stmt->fetchColumn();
            if ($openClientReports>0) {
                $id='boss-client-reports-'.$openClientReports;
                $items[]=[
                    'id'=>$id,
                    'type'=>'warning',
                    'icon'=>'support_agent',
                    'title'=>'Réclamations Clients à traiter',
                    'message'=>$openClientReports.' signalement(s) Client en attente ou en cours.',
                    'time'=>date('Y-m-d H:i:s'),
                    'link'=>'/boss/reclamations.php',
                    'read'=>!empty($seenIds[$id]),
                ];
            }

            $usage = (new Subscription($this->db))->usageForBoss($this->bossId);
            if (($usage['expiry_alert'] ?? null) === 'expired') {
                $id = 'boss-sub-expired-' . date('Y-m-d');
                $items[] = [
                    'id' => $id,
                    'type' => 'danger',
                    'icon' => 'workspace_premium',
                    'title' => 'Abonnement expiré — Mode lecture seule',
                    'message' => 'Votre abonnement est expiré. Activez ou renouvelez une formule pour débloquer les transactions.',
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/abonnement.php',
                    'read' => !empty($seenIds[$id]),
                ];
            } elseif (in_array($usage['expiry_alert'] ?? null, ['critical', 'warning'], true)) {
                $days = (int)($usage['days_remaining'] ?? 0);
                $isCrit = ($usage['expiry_alert'] ?? '') === 'critical';
                $id = 'boss-sub-exp-' . $usage['expiry_alert'] . '-' . date('Y-m-d');
                $items[] = [
                    'id' => $id,
                    'type' => $isCrit ? 'danger' : 'warning',
                    'icon' => 'event_upcoming',
                    'title' => ($isCrit ? 'Urgent : expiration dans ' : 'Abonnement expire dans ') . $days . ' jour(s)',
                    'message' => 'Renouvelez votre abonnement avant la date limite pour éviter le passage en lecture seule.',
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/abonnement.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }
            if (!empty($usage['partners_reached'])) {
                $id = 'boss-limit-partners-' . date('Y-m-d');
                $items[] = [
                    'id' => $id,
                    'type' => 'warning',
                    'icon' => 'group_add',
                    'title' => 'Limite de partenaires atteinte',
                    'message' => $usage['partners_count'] . '/' . $usage['partners_limit'] . ' partenaires utilisés. Passez au plan supérieur pour recruter davantage.',
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/abonnement.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }
            if (!empty($usage['transactions_reached'])) {
                $id = 'boss-limit-tx-' . date('Y-m');
                $items[] = [
                    'id' => $id,
                    'type' => 'danger',
                    'icon' => 'swap_horiz',
                    'title' => 'Limite mensuelle de transactions atteinte',
                    'message' => $usage['transactions_month'] . '/' . $usage['transactions_limit'] . ' ventes ce mois-ci. Upgradez votre plan pour continuer à vendre.',
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/abonnement.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }

            $accountModel = new BossAccount($this->db);
            $account = $accountModel->summary($this->bossId);
            $balanceAlert = $accountModel->alertSummary($this->bossId);
            if ((int)$account['available_to_allocate'] < 0) {
                $id = 'boss-overalloc-' . date('Y-m-d');
                $items[] = [
                    'id' => $id,
                    'type' => 'danger',
                    'icon' => 'account_balance',
                    'title' => 'Plafonds supérieurs au Compte Général',
                    'message' => 'Les plafonds cumulés dépassent le solde de ' . formatMoney(abs((int)$account['available_to_allocate'])) . '. Rechargez le compte ou ajustez les plafonds.',
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/compte-general.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }
            if (($balanceAlert['level'] ?? 'ok') === 'critical') {
                $id = 'boss-critbal-' . date('Y-m-d');
                $items[] = [
                    'id' => $id,
                    'type' => 'danger',
                    'icon' => 'emergency_home',
                    'title' => $balanceAlert['title'],
                    'message' => $balanceAlert['message'],
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/compte-general.php',
                    'read' => !empty($seenIds[$id]),
                ];
            } elseif (($balanceAlert['level'] ?? 'ok') === 'low') {
                $id = 'boss-lowbal-' . date('Y-m-d');
                $items[] = [
                    'id' => $id,
                    'type' => 'warning',
                    'icon' => 'savings',
                    'title' => $balanceAlert['title'],
                    'message' => $balanceAlert['message'],
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/compte-general.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }

            $stmt = $this->db->prepare(
                "SELECT u.id, u.name, c.used_today, c.daily_limit
                 FROM partner_ceilings c JOIN users u ON u.id=c.partner_id
                 WHERE c.boss_id=? AND c.daily_limit>0 AND c.used_today*100/c.daily_limit>=80
                 ORDER BY c.used_today*100/c.daily_limit DESC LIMIT 6"
            );
            $stmt->execute([$this->bossId]);
            foreach ($stmt->fetchAll() as $p) {
                $pct = (int)round((int)$p['used_today'] * 100 / (int)$p['daily_limit']);
                $id = 'boss-ceil-' . $p['id'] . '-' . date('Y-m-d');
                $items[] = [
                    'id' => $id,
                    'type' => $pct >= 100 ? 'danger' : 'warning',
                    'icon' => 'speed',
                    'title' => 'Plafond partenaire à ' . $pct . '% — ' . $p['name'],
                    'message' => formatMoney($p['used_today']) . ' utilisés sur ' . formatMoney($p['daily_limit']) . '.',
                    'time' => date('Y-m-d H:i:s'),
                    'link' => '/boss/plafonds.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }

            $stmt = $this->db->prepare(
                "SELECT c.id, c.amount_collected, c.status, c.created_at, u.name AS partner_name
                 FROM cash_closures c JOIN users u ON u.id=c.partner_id
                 WHERE c.boss_id=? AND c.status<>'validated'
                 ORDER BY c.created_at DESC LIMIT 8"
            );
            $stmt->execute([$this->bossId]);
            foreach ($stmt->fetchAll() as $c) {
                $id = 'boss-cash-' . $c['id'] . '-' . $c['status'];
                $items[] = [
                    'id' => $id,
                    'type' => 'warning',
                    'icon' => 'point_of_sale',
                    'title' => 'Caisse à valider — ' . $c['partner_name'],
                    'message' => 'Reversement de ' . formatMoney($c['amount_collected']) . ' en attente de validation.',
                    'time' => $c['created_at'],
                    'link' => '/boss/caisse.php',
                    'read' => !empty($seenIds[$id]),
                ];
            }

            $stmt = $this->db->prepare(
                "SELECT t.id, t.reference, t.client_phone, t.amount, t.created_at
                 FROM transactions t
                 WHERE t.boss_id=? AND t.status IN ('pending','failed')
                 ORDER BY t.created_at DESC LIMIT 6"
            );
            $stmt->execute([$this->bossId]);
            foreach ($stmt->fetchAll() as $tx) {
                $id = 'boss-tx-' . $tx['id'];
                $items[] = [
                    'id' => $id,
                    'type' => 'danger',
                    'icon' => 'warning',
                    'title' => 'Transaction ' . $tx['reference'] . ' à vérifier',
                    'message' => 'Montant ' . formatMoney($tx['amount']) . ' pour ' . $tx['client_phone'] . '.',
                    'time' => $tx['created_at'],
                    'link' => '/boss/transaction-detail.php?id=' . (int)$tx['id'],
                    'read' => !empty($seenIds[$id]),
                ];
            }
        } catch (Throwable $e) {
            error_log('Notifications Boss error: ' . $e->getMessage());
        }

        usort($items, static fn(array $a, array $b): int => strcmp((string)$b['time'], (string)$a['time']));
        return $items;
    }

    private function countUnreadNotifications(): int
    {
        $count = 0;
        foreach ($this->buildNotifications() as $item) {
            if (empty($item['read'])) $count++;
        }
        return $count;
    }

    private function validateCsrf(bool $requireWritable = true): void
    {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            die('Session invalide.');
        }
        if ($requireWritable) {
            $this->requireWritableSubscription();
        }
    }

    private function requireWritableSubscription(): void
    {
        try {
            (new Subscription($this->db))->assertWritable($this->bossId);
        } catch (DomainException $e) {
            $_SESSION['_boss_open_upgrade_modal'] = $e->getMessage();
            bossSetFlash('error', $e->getMessage());
            $path = parse_url((string)($_SERVER['REQUEST_URI'] ?? '/boss/index.php'), PHP_URL_PATH);
            redirect(is_string($path) && str_starts_with($path, '/boss/') ? $path : '/boss/index.php');
        }
    }

    private function requirePlanFeature(string $feature, string $redirectPath): void
    {
        $sub = new Subscription($this->db);
        $value = $feature === 'client_platform'
            ? $sub->featureEnabledForBoss($this->bossId, $feature, false)
            : $sub->featureValueForBoss($this->bossId, $feature, false);
        if ($value === false || $value === null || $value === '' || $value === 'none' || $value === '0') {
            $msg = 'Cette fonctionnalité n’est pas incluse dans votre plan actif. Passez à un plan supérieur pour la débloquer.';
            $_SESSION['_boss_open_upgrade_modal'] = $msg;
            bossSetFlash('error', $msg);
            redirect($redirectPath);
        }
    }
}
