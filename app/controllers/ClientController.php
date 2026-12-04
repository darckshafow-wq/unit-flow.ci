<?php
require_once __DIR__ . '/../models/Offer.php';
require_once __DIR__ . '/../models/Subscription.php';
require_once __DIR__ . '/../services/ClientSubscriptionService.php';

class ClientController
{
    private PDO $db;
    private int $clientId;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
        $this->clientId = (int)Session::get('user_id', 0);
    }

    private function hasExtendedUserColumns(): bool
    {
        try {
            return (bool)$this->db->query("SHOW COLUMNS FROM users LIKE 'business_name'")->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function currentClient(): ?array
    {
        if ($this->clientId <= 0) {
            return null;
        }
        $bossCols = $this->hasExtendedUserColumns()
            ? "b.name AS boss_name, b.business_name AS agency_name, b.city AS agency_city, b.phone AS agency_phone"
            : "b.name AS boss_name, NULL AS agency_name, NULL AS agency_city, b.phone AS agency_phone";
        $row = $this->queryRow(
            "SELECT u.id, u.boss_id, u.referred_by_partner_id, u.name, u.email, u.phone, u.created_at,
                    p.name AS partner_name, p.promo_code AS partner_promo_code, p.phone AS partner_phone,
                    {$bossCols}
             FROM users u
             LEFT JOIN users p ON p.id=u.referred_by_partner_id AND p.role='partenaire'
             LEFT JOIN users b ON b.id=u.boss_id AND b.role='boss'
             WHERE u.id=? AND u.role='client' AND u.is_active=1
             LIMIT 1",
            [$this->clientId]
        );
        if ($row) {
            $row['effective_agency_name'] = trim((string)($row['agency_name'] ?? '')) !== ''
                ? (string)$row['agency_name']
                : (string)($row['boss_name'] ?? '');
        }
        return $row;
    }

    private function render(string $view, array $data = []): void
    {
        $client = $data['client'] ?? $this->currentClient();
        $data['client'] = $client;
        $data['unreadNotificationsCount'] = $client ? $this->countUnreadNotifications($client) : 0;
        extract($data);
        require_once __DIR__ . '/../../views/client/layout.php';
        clientLayoutContext([
            'client' => $client,
            'unreadNotificationsCount' => $data['unreadNotificationsCount'],
        ]);
        require __DIR__ . '/../../views/client/' . $view . '.php';
    }

    private function renderAuth(string $view, array $data = []): void
    {
        extract($data);
        require_once __DIR__ . '/../../views/client/layout.php';
        require __DIR__ . '/../../views/client/' . $view . '.php';
    }

    private function csrf(): void
    {
        if (!hash_equals(csrf_token(), (string)($_POST['csrf_token'] ?? ''))) {
            http_response_code(403);
            die('Session invalide.');
        }
    }

    public function home(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $bossId = $client['boss_id'] ? (int)$client['boss_id'] : null;
        $offers = (new Offer($this->db))->activeForClient($bossId);
        $popularOffers = array_slice($offers, 0, 6);

        $recentTransactions = [];
        $awaitingAgencyTx = null;
        if (!empty($client['phone'])) {
            $recentTransactions = $this->query(
                "SELECT t.id, t.reference, t.offer_id, t.client_id, t.operator_response, t.client_phone, t.amount, t.payment_method, t.status, t.created_at,
                        o.name AS offer_name, o.operator
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.client_id=? OR (t.client_id IS NULL AND t.operator_response='SELF_SERVICE' AND t.client_phone=?)
                 ORDER BY t.created_at DESC
                 LIMIT 4",
                [(int)$client['id'], $client['phone']]
            );
            $awaitingAgencyTx = $this->queryRow(
                "SELECT t.id, t.reference, t.amount, o.name AS offer_name, o.operator
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.client_id=? AND t.status='awaiting_agency'
                 ORDER BY t.created_at DESC
                 LIMIT 1",
                [(int)$client['id']]
            );
        }

        $this->render('home', compact('client', 'popularOffers', 'offers', 'recentTransactions', 'awaitingAgencyTx'));
    }

    public function catalogue(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $bossId = $client['boss_id'] ? (int)$client['boss_id'] : null;
        $allOffers = (new Offer($this->db))->activeForClient($bossId);

        $operator = trim((string)($_GET['operator'] ?? ''));
        $type = trim((string)($_GET['type'] ?? ''));
        $search = trim((string)($_GET['q'] ?? ''));

        $offers = array_values(array_filter($allOffers, static function (array $o) use ($operator, $type, $search): bool {
            if ($operator !== '' && stripos((string)$o['operator'], $operator) === false) {
                return false;
            }
            if ($type !== '' && strcasecmp((string)($o['type'] ?? ''), $type) !== 0) {
                return false;
            }
            if ($search !== '') {
                $hay = strtolower(($o['name'] ?? '') . ' ' . ($o['description'] ?? '') . ' ' . ($o['operator'] ?? ''));
                if (strpos($hay, strtolower($search)) === false) {
                    return false;
                }
            }
            return true;
        }));

        $this->render('catalogue', compact('client', 'offers', 'operator', 'type', 'search'));
    }

    public function offerDetail(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $offerId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $bossId = $client['boss_id'] ? (int)$client['boss_id'] : null;
        $offer = $offerId ? (new Offer($this->db))->findForClient($bossId, $offerId) : null;

        if (!$offer) {
            bossSetFlash('error', 'Cette offre est introuvable ou indisponible.');
            redirect('/client/catalogue.php');
        }

        $this->render('offer', compact('client', 'offer'));
    }

    public function subscribe(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }

        $subService = new ClientSubscriptionService($this->db);
        $offerModel = new Offer($this->db);
        $sponsorBossId = !empty($client['boss_id']) ? (int)$client['boss_id'] : 0;
        $allOffers = $offerModel->activeForClient($sponsorBossId > 0 ? $sponsorBossId : null);

        $preselectedOfferId = filter_var($_GET['offer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        $preselectedOperator = trim((string)($_GET['operator'] ?? ''));

        $offersPayload = [];
        foreach ($allOffers as $o) {
            $oid = (int)$o['id'];
            $opKey = Validator::normalizeOperatorKey((string)($o['operator'] ?? '')) ?? (string)($o['operator'] ?? '');
            if ($preselectedOfferId === $oid && $preselectedOperator === '') {
                $preselectedOperator = $opKey;
            }
            $sponsorCapable = false;
            $sponsorReason = null;
            $sponsorAgencyName = '';
            if ($sponsorBossId > 0) {
                $eval = $subService->evaluateAgencyCapability($sponsorBossId, $oid, false);
                $sponsorCapable = (bool)$eval['capable'];
                $sponsorReason = $eval['reason'];
                $sponsorAgencyName = $eval['agency_name'];
            }
            $capableAgencies = $subService->findCapableAgencies($oid, $sponsorCapable ? null : ($sponsorBossId > 0 ? $sponsorBossId : null));
            $offersPayload[] = [
                'id' => $oid,
                'name' => (string)$o['name'],
                'description' => (string)($o['description'] ?? ''),
                'operator' => $opKey,
                'type' => (string)($o['type'] ?? 'data'),
                'price' => (int)$o['price'],
                'sponsor_capable' => $sponsorCapable,
                'sponsor_reason' => $sponsorReason,
                'sponsor_agency_name' => $sponsorAgencyName,
                'capable_agencies' => $capableAgencies,
            ];
        }

        $isSponsored = $sponsorBossId > 0;
        $gatewayConfigured = (new GatewayService())->isConfigured();
        $this->render('subscribe', compact(
            'client',
            'allOffers',
            'offersPayload',
            'preselectedOfferId',
            'preselectedOperator',
            'isSponsored',
            'gatewayConfigured'
        ));
    }

    public function chooseAgency(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }

        $subService = new ClientSubscriptionService($this->db);
        $txId = filter_var($_REQUEST['tx_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;

        if ($txId > 0) {
            $tx = $this->queryRow(
                "SELECT t.*, o.name AS offer_name, o.operator
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.id=? AND t.client_id=?
                 LIMIT 1",
                [$txId, (int)$client['id']]
            );
            if (!$tx) {
                bossSetFlash('error', 'Transaction introuvable.');
                redirect('/client/historique.php');
            }
            if ($tx['status'] !== TRANSACTION_AWAITING_AGENCY) {
                redirect('/client/transaction-detail.php?id=' . $txId);
            }

            $capableAgencies = $subService->findCapableAgencies((int)$tx['offer_id'], (int)$tx['boss_id'], (int)$tx['amount']);

            if ($_SERVER['REQUEST_METHOD'] === 'POST') {
                $this->csrf();
                if (!consume_idempotency_key($_POST['idempotency_key'] ?? null)) {
                    bossSetFlash('error', 'Cette demande a déjà été traitée. Vérifiez vos achats.');
                    redirect('/client/transaction-detail.php?id=' . $txId);
                }
                $action = (string)($_POST['action'] ?? 'select_agency');
                try {
                    if ($action === 'request_refund') {
                        $res = $subService->refundAwaitingTransaction($txId, (int)$client['id']);
                        $_SESSION['_client_last_tx'] = $res;
                        redirect('/client/confirmation.php');
                    }
                    $newBossId = filter_var($_POST['boss_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                    if (!$newBossId) {
                        throw new DomainException('Veuillez sélectionner une agence disponible.');
                    }
                    $res = $subService->fulfillWithSelectedAgency($txId, (int)$client['id'], (int)$newBossId);
                    if (($res['outcome'] ?? '') === 'awaiting_agency') {
                        bossSetFlash('error', $res['message']);
                        redirect('/client/choisir-agence.php?tx_id=' . $txId);
                    }
                    $_SESSION['_client_last_tx'] = $res;
                    redirect('/client/confirmation.php');
                } catch (DomainException $e) {
                    bossSetFlash('error', $e->getMessage());
                    redirect('/client/choisir-agence.php?tx_id=' . $txId);
                } catch (Throwable $e) {
                    error_log('Choix agence client échoué: ' . $e->getMessage());
                    bossSetFlash('error', 'Impossible de finaliser avec cette agence. Réessayez.');
                    redirect('/client/choisir-agence.php?tx_id=' . $txId);
                }
            }

            $this->render('choose-agency', compact('client', 'tx', 'capableAgencies'));
            return;
        }

        // Mode pré-paiement (Éventualité C ou changement avant paiement)
        $offerId = filter_var($_GET['offer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 0;
        if ($offerId <= 0) {
            redirect('/client/souscrire.php');
        }
        $offer = (new Offer($this->db))->findGlobal($offerId);
        if (!$offer) {
            bossSetFlash('error', 'Offre introuvable.');
            redirect('/client/catalogue.php');
        }
        $capableAgencies = $subService->findCapableAgencies($offerId);
        $tx = null;
        $this->render('choose-agency', compact('client', 'tx', 'offer', 'capableAgencies'));
    }

    public function payment(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $subService = new ClientSubscriptionService($this->db);
        $sponsorBossId = !empty($client['boss_id']) ? (int)$client['boss_id'] : 0;
        $offerModel = new Offer($this->db);
        $offers = $offerModel->activeForClient($sponsorBossId > 0 ? $sponsorBossId : null);

        $selectedOfferId = filter_var($_REQUEST['offer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $selectedOffer = $selectedOfferId ? $offerModel->findForClient($sponsorBossId > 0 ? $sponsorBossId : null, $selectedOfferId) : ($offers[0] ?? null);
        $chosenBossId = filter_var($_REQUEST['boss_id'] ?? 0, FILTER_VALIDATE_INT) ?: $sponsorBossId;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $action = (string)($_POST['action'] ?? 'pay_now');
            if ($action === 'pay_now' && !consume_idempotency_key($_POST['idempotency_key'] ?? null)) {
                bossSetFlash('error', 'Ce paiement a déjà été envoyé. Consultez votre historique.');
                redirect('/client/historique.php');
            }
            $offerId = filter_var($_POST['offer_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $recipientPhone = trim((string)($_POST['client_phone'] ?? $_POST['recipient_phone'] ?? $client['phone'] ?? ''));
            $paymentMethod = trim((string)($_POST['payment_method'] ?? 'Wave'));
            $postBossId = filter_var($_POST['boss_id'] ?? 0, FILTER_VALIDATE_INT) ?: $sponsorBossId;
            $simulateFailure = !empty($_POST['simulate_post_pay_failure'])
                && ((getenv('APP_DEBUG') === 'true') || (getenv('APP_ENV') ?: 'local') === 'local');

            if ($action === 'verify_only') {
                // Backward-compatible phone verification mode if triggered
                $phoneValidationMessage = '';
                $phoneValidationError = false;
                $phoneVerified = false;
                $verifiedPhone = '';
                if (!$selectedOffer) {
                    $phoneValidationMessage = 'Cette offre n’est plus disponible.';
                    $phoneValidationError = true;
                } elseif (!Validator::isValidCiPhoneFormat($recipientPhone)) {
                    $phoneValidationMessage = 'Ce numéro n’est pas valide. Saisissez 10 chiffres, avec ou sans indicatif +225.';
                    $phoneValidationError = true;
                } else {
                    $phoneCheck = Validator::validatePhoneMatchesOperator($recipientPhone, (string)$selectedOffer['operator']);
                    if (!$phoneCheck['valid']) {
                        $phoneValidationMessage = (string)$phoneCheck['message'];
                        $phoneValidationError = true;
                    } else {
                        $phoneVerified = true;
                        $verifiedPhone = '+225 ' . Validator::extractCiLocalDigits($recipientPhone);
                        $phoneValidationMessage = 'Numéro vérifié pour ' . $phoneCheck['operator'] . '.';
                    }
                }
                $capableAgencies = $selectedOffer ? $subService->findCapableAgencies((int)$selectedOffer['id']) : [];
                $gatewayConfigured = (new GatewayService())->isConfigured();
                $this->render('payment', compact('client', 'offers', 'selectedOffer', 'chosenBossId', 'capableAgencies', 'recipientPhone', 'phoneValidationMessage', 'phoneValidationError', 'phoneVerified', 'verifiedPhone', 'gatewayConfigured'));
                return;
            }

            if (!$offerId) {
                bossSetFlash('error', 'Veuillez sélectionner une offre valide.');
                redirect('/client/souscrire.php');
            }

            try {
                $res = $subService->initiateAndProcess(
                    $client,
                    (int)$offerId,
                    $recipientPhone,
                    (int)$postBossId,
                    $paymentMethod,
                    $simulateFailure
                );
                if (($res['outcome'] ?? '') === 'awaiting_agency') {
                    redirect('/client/choisir-agence.php?tx_id=' . (int)$res['transaction_id']);
                }
                $_SESSION['_client_last_tx'] = $res;
                redirect('/client/confirmation.php');
            } catch (DomainException $e) {
                bossSetFlash('error', $e->getMessage());
                redirect('/client/paiement.php?offer_id=' . (int)$offerId . ($postBossId > 0 ? '&boss_id=' . (int)$postBossId : ''));
            } catch (Throwable $e) {
                error_log('Paiement client échoué: ' . $e->getMessage());
                $_SESSION['_client_last_tx'] = [
                    'outcome' => 'payment_failed',
                    'success' => false,
                    'offer_id' => (int)$offerId,
                    'message' => 'Le paiement n’a pas pu être finalisé. Aucun débit n’a été conservé.',
                ];
                redirect('/client/confirmation.php');
            }
        }

        $recipientPhone = trim((string)($_GET['phone'] ?? $client['phone'] ?? ''));
        $phoneValidationMessage = '';
        $phoneValidationError = false;
        $phoneVerified = false;
        $verifiedPhone = '';
        $capableAgencies = $selectedOffer ? $subService->findCapableAgencies((int)$selectedOffer['id']) : [];
        $sponsorCapable = $selectedOffer && $sponsorBossId > 0
            ? $subService->evaluateAgencyCapability($sponsorBossId, (int)$selectedOffer['id'], false)
            : null;
        $gatewayConfigured = (new GatewayService())->isConfigured();

        $this->render('payment', compact(
            'client',
            'offers',
            'selectedOffer',
            'chosenBossId',
            'capableAgencies',
            'sponsorCapable',
            'recipientPhone',
            'phoneValidationMessage',
            'phoneValidationError',
            'phoneVerified',
            'verifiedPhone',
            'gatewayConfigured'
        ));
    }

    public function confirmation(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $result = $_SESSION['_client_last_tx'] ?? null;
        unset($_SESSION['_client_last_tx']);

        if (!$result && !empty($_GET['id'])) {
            $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id && !empty($client['phone'])) {
                $subService = new ClientSubscriptionService($this->db);
                $extraCols = $subService->hasWorkflowColumns()
                    ? ", t.payment_status, t.payment_reference, t.refund_reference, t.failure_reason, t.refunded_at"
                    : "";
                $tx = $this->queryRow(
                    "SELECT t.id, t.boss_id, t.client_id, t.operator_response, t.reference, t.offer_id, t.client_phone, t.amount, t.payment_method, t.status, t.executed_at, t.created_at,
                            o.name AS offer_name, o.operator{$extraCols}
                     FROM transactions t
                     LEFT JOIN offers o ON o.id=t.offer_id
                     WHERE t.id=? AND (t.client_id=? OR (t.client_id IS NULL AND t.operator_response='SELF_SERVICE' AND t.client_phone=?))
                     LIMIT 1",
                    [$id, (int)$client['id'], $client['phone']]
                );
                if ($tx) {
                    $legacyUnverified = empty($tx['client_id']) && $tx['operator_response'] === 'SELF_SERVICE';
                    $agencyInfo = !empty($tx['boss_id']) ? $subService->getAgencyInfo((int)$tx['boss_id']) : null;
                    $result = [
                        'outcome' => $tx['status'],
                        'success' => $tx['status'] === 'success' && !$legacyUnverified,
                        'legacy_unverified' => $legacyUnverified,
                        'message' => $legacyUnverified
                            ? 'Cette ancienne opération précède la connexion du paiement Mobile Money. Le paiement et la livraison ne sont pas confirmés par le système.'
                            : match ($tx['status']) {
                                'success' => 'Achat confirmé ! Votre forfait est activé.',
                                'refunded' => 'Souscription échouée après paiement. Votre remboursement a été effectué.',
                                'failed_after_payment' => 'Paiement reçu, souscription échouée. Remboursement en cours.',
                                'awaiting_agency' => 'Paiement confirmé. Sélectionnez une autre agence pour activer votre forfait.',
                                default => 'Transaction non aboutie.',
                            },
                        'transaction_id' => (int)$tx['id'],
                        'reference' => $tx['reference'],
                        'offer_id' => (int)$tx['offer_id'],
                        'offer_name' => $tx['offer_name'],
                        'operator' => $tx['operator'],
                        'client_phone' => $tx['client_phone'],
                        'amount' => (int)$tx['amount'],
                        'payment_method' => $tx['payment_method'],
                        'payment_reference' => $tx['payment_reference'] ?? null,
                        'refund_reference' => $tx['refund_reference'] ?? null,
                        'failure_reason' => $tx['failure_reason'] ?? null,
                        'agency_name' => $agencyInfo['agency_name'] ?? null,
                        'executed_at' => $tx['executed_at'] ?: $tx['created_at'],
                    ];
                }
            }
        }

        if (!$result) {
            redirect('/client/index.php');
        }

        $this->render('confirmation', compact('client', 'result'));
    }

    public function history(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }

        $search = trim((string)($_GET['q'] ?? ''));
        $status = trim((string)($_GET['status'] ?? ''));
        $period = trim((string)($_GET['period'] ?? 'all'));

        $rows = [];
        $totalSpent = 0;
        if (!empty($client['phone'])) {
            $sql = "SELECT t.id, t.reference, t.offer_id, t.client_id, t.operator_response, t.client_phone, t.amount, t.payment_method, t.status, t.created_at,
                           o.name AS offer_name, o.operator
                    FROM transactions t
                    LEFT JOIN offers o ON o.id=t.offer_id
                    WHERE (t.client_id=? OR (t.client_id IS NULL AND t.operator_response='SELF_SERVICE' AND t.client_phone=?))";
            $params = [(int)$client['id'], $client['phone']];

            $allowedStatuses = ['success', 'pending', 'awaiting_agency', 'failed', 'failed_after_payment', 'refunded', 'cancelled'];
            if ($status !== '' && in_array($status, $allowedStatuses, true)) {
                $sql .= " AND t.status=?";
                $params[] = $status;
            } else {
                $status = '';
            }
            if ($search !== '') {
                $sql .= " AND (t.reference LIKE ? OR o.name LIKE ? OR o.operator LIKE ?)";
                $params[] = "%$search%";
                $params[] = "%$search%";
                $params[] = "%$search%";
            }
            if ($period === 'today') {
                $sql .= " AND DATE(t.created_at)=CURDATE()";
            } elseif ($period === 'week') {
                $sql .= " AND t.created_at>=DATE_SUB(CURDATE(), INTERVAL 6 DAY)";
            } elseif ($period === 'month') {
                $sql .= " AND YEAR(t.created_at)=YEAR(CURDATE()) AND MONTH(t.created_at)=MONTH(CURDATE())";
            } else {
                $period = 'all';
            }

            $sql .= " ORDER BY t.created_at DESC LIMIT 150";
            $rows = $this->query($sql, $params);
            foreach ($rows as $r) {
                if ($r['status'] === 'success'
                    && !(empty($r['client_id']) && $r['operator_response'] === 'SELF_SERVICE')) {
                    $totalSpent += (int)$r['amount'];
                }
            }
        }

        $this->render('history', compact('client', 'rows', 'search', 'status', 'period', 'totalSpent'));
    }

    public function transactionDetail(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $transaction = null;
        $subService = new ClientSubscriptionService($this->db);
        if ($id) {
            $extraCols = $subService->hasWorkflowColumns()
                ? ", t.payment_status, t.payment_reference, t.refund_reference, t.failure_reason, t.refunded_at"
                : "";
            $transaction = $this->queryRow(
                "SELECT t.id, t.boss_id, t.client_id, t.operator_response, t.reference, t.offer_id, t.client_phone, t.amount, t.payment_method, t.status,
                        t.executed_at, t.created_at, o.name AS offer_name, o.operator, o.type AS offer_type{$extraCols}
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.id=? AND (t.client_id=? OR (t.client_id IS NULL AND t.operator_response='SELF_SERVICE' AND t.client_phone=?))
                 LIMIT 1",
                [$id, (int)$client['id'], $client['phone']]
            );
        }
        if (!$transaction) {
            bossSetFlash('error', 'Transaction introuvable.');
            redirect('/client/historique.php');
        }

        $agencyInfo = !empty($transaction['boss_id']) ? $subService->getAgencyInfo((int)$transaction['boss_id']) : null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $category = (string)($_POST['category'] ?? '');
            $message = trim((string)($_POST['message'] ?? ''));
            if (!in_array($category, ['not_received', 'wrong_number', 'payment_problem', 'other'], true)
                || $message === '' || mb_strlen($message) > 1000) {
                bossSetFlash('error', 'Choisissez un motif et décrivez le problème (1 000 caractères maximum).');
                redirect('/client/transaction-detail.php?id=' . $id);
            }
            if (empty($transaction['boss_id'])) {
                bossSetFlash('error', 'Cette ancienne transaction ne peut pas être signalée depuis cet espace. Contactez le support.');
                redirect('/client/transaction-detail.php?id=' . $id);
            }
            try {
                $stmt = $this->db->prepare("INSERT INTO client_transaction_reports
                    (transaction_id,client_id,boss_id,category,message) VALUES (?,?,?,?,?)");
                $stmt->execute([$id, (int)$client['id'], (int)$transaction['boss_id'], $category, $message]);
                bossSetFlash('success', 'Votre signalement a été transmis au Boss responsable.');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    bossSetFlash('error', 'Un signalement existe déjà pour cette transaction.');
                } else {
                    error_log('Signalement client échoué: ' . $e->getCode());
                    bossSetFlash('error', 'Le signalement n’a pas pu être enregistré. Réessayez.');
                }
            }
            redirect('/client/transaction-detail.php?id=' . $id);
        }

        $report = $this->queryRow("SELECT id,category,message,status,resolution_note,created_at,updated_at
            FROM client_transaction_reports WHERE transaction_id=? AND client_id=? LIMIT 1",
            [$id, (int)$client['id']]);
        $this->render('transaction-detail', compact('client', 'transaction', 'agencyInfo', 'report'));
    }

    public function receipt(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $subService = new ClientSubscriptionService($this->db);
        $extraCols = $subService->hasWorkflowColumns()
            ? ", t.payment_status, t.payment_reference, t.refund_reference, t.failure_reason, t.refunded_at"
            : "";
        $transaction = $id ? $this->queryRow(
            "SELECT t.id, t.boss_id, t.client_id, t.operator_response, t.reference, t.offer_id, t.client_phone, t.amount, t.payment_method, t.status,
                    t.executed_at, t.created_at, o.name AS offer_name, o.operator, o.type AS offer_type{$extraCols}
             FROM transactions t
             LEFT JOIN offers o ON o.id=t.offer_id
             WHERE t.id=? AND (t.client_id=? OR (t.client_id IS NULL AND t.operator_response='SELF_SERVICE' AND t.client_phone=?))
             LIMIT 1",
            [$id, (int)$client['id'], $client['phone']]
        ) : null;

        if (!$transaction) {
            bossSetFlash('error', 'Reçu introuvable.');
            redirect('/client/historique.php');
        }

        $agencyInfo = !empty($transaction['boss_id']) ? $subService->getAgencyInfo((int)$transaction['boss_id']) : null;

        if (($_GET['format'] ?? '') === 'txt') {
            $ref = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$transaction['reference']);
            header('Content-Type: text/plain; charset=utf-8');
            header('Content-Disposition: attachment; filename="recu-' . $ref . '.txt"');
            echo "REÇU DE SOUSCRIPTION — UnitFlow / TransfertPro CI\n";
            echo "==================================================\n";
            echo "Référence         : " . $transaction['reference'] . "\n";
            echo "Client            : " . ($client['name'] ?? '-') . "\n";
            echo "Numéro rechargé   : " . $transaction['client_phone'] . "\n";
            echo "Opérateur         : " . ($transaction['operator'] ?? '-') . "\n";
            echo "Offre             : " . ($transaction['offer_name'] ?? '-') . "\n";
            echo "Agence            : " . ($agencyInfo['agency_name'] ?? 'Plateforme') . "\n";
            echo "Montant           : " . formatMoney($transaction['amount']) . "\n";
            echo "Paiement          : " . ($transaction['payment_method'] ?? '-') . "\n";
            if (!empty($transaction['payment_reference'])) {
                echo "Réf. Paiement     : " . $transaction['payment_reference'] . "\n";
            }
            if (!empty($transaction['refund_reference'])) {
                echo "Réf. Remboursement: " . $transaction['refund_reference'] . "\n";
            }
            echo "Statut            : " . $transaction['status'] . "\n";
            echo "Date              : " . formatDate($transaction['executed_at'] ?: $transaction['created_at']) . "\n";
            exit;
        }

        if (!empty($_GET['download'])) {
            $ref = preg_replace('/[^A-Za-z0-9_-]/', '', (string)$transaction['reference']);
            header('Content-Type: text/html; charset=utf-8');
            header('Content-Disposition: attachment; filename="recu-' . $ref . '.html"');
        }

        require __DIR__ . '/../../views/client/receipt.php';
    }

    public function transactionStatusApi(): void
    {
        header('Content-Type: application/json; charset=utf-8');
        $client = $this->currentClient();
        if (!$client) {
            http_response_code(401);
            echo json_encode(['success' => false, 'error' => 'Non authentifié']);
            exit;
        }
        $id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $subService = new ClientSubscriptionService($this->db);
        $extraCols = $subService->hasWorkflowColumns()
            ? ", payment_status, payment_reference, refund_reference, failure_reason, refunded_at"
            : "";
        $tx = $id ? $this->queryRow(
            "SELECT id, reference, status, executed_at, created_at{$extraCols}
             FROM transactions
             WHERE id=? AND (client_id=? OR (client_id IS NULL AND operator_response='SELF_SERVICE' AND client_phone=?))
             LIMIT 1",
            [$id, (int)$client['id'], $client['phone']]
        ) : null;

        if (!$tx) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => 'Transaction introuvable']);
            exit;
        }

        require_once __DIR__ . '/../../views/client/layout.php';
        echo json_encode([
            'success' => true,
            'id' => (int)$tx['id'],
            'reference' => $tx['reference'],
            'status' => $tx['status'],
            'status_label' => clientStatusLabel((string)$tx['status']),
            'payment_status' => $tx['payment_status'] ?? null,
            'payment_reference' => $tx['payment_reference'] ?? null,
            'refund_reference' => $tx['refund_reference'] ?? null,
            'failure_reason' => $tx['failure_reason'] ?? null,
            'executed_at' => $tx['executed_at'],
            'refunded_at' => $tx['refunded_at'] ?? null,
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    public function support(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $txId = filter_var($_POST['transaction_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            $category = (string)($_POST['category'] ?? '');
            $message = trim((string)($_POST['message'] ?? ''));

            if (!$txId || !in_array($category, ['not_received', 'wrong_number', 'payment_problem', 'other'], true)
                || $message === '' || mb_strlen($message) > 1000) {
                bossSetFlash('error', 'Sélectionnez une transaction, un motif et décrivez votre problème (max 1 000 caractères).');
                redirect('/client/aide.php');
            }

            $tx = $this->queryRow(
                "SELECT id, boss_id FROM transactions
                 WHERE id=? AND (client_id=? OR (client_id IS NULL AND operator_response='SELF_SERVICE' AND client_phone=?))
                 LIMIT 1",
                [$txId, (int)$client['id'], $client['phone']]
            );
            if (!$tx || empty($tx['boss_id'])) {
                bossSetFlash('error', 'Transaction introuvable ou sans agence rattachée.');
                redirect('/client/aide.php');
            }

            try {
                $stmt = $this->db->prepare(
                    "INSERT INTO client_transaction_reports (transaction_id,client_id,boss_id,category,message)
                     VALUES (?,?,?,?,?)"
                );
                $stmt->execute([$txId, (int)$client['id'], (int)$tx['boss_id'], $category, $message]);
                bossSetFlash('success', 'Votre demande d’assistance a bien été envoyée.');
            } catch (PDOException $e) {
                if ($e->getCode() === '23000') {
                    bossSetFlash('error', 'Un signalement existe déjà pour cette transaction.');
                } else {
                    error_log('Support client échoué: ' . $e->getMessage());
                    bossSetFlash('error', 'Impossible d’envoyer la demande pour le moment.');
                }
            }
            redirect('/client/aide.php');
        }

        $recentTransactions = [];
        if (!empty($client['phone'])) {
            $recentTransactions = $this->query(
                "SELECT t.id, t.reference, t.amount, t.status, t.created_at, o.name AS offer_name, o.operator
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.boss_id IS NOT NULL
                   AND (t.client_id=? OR (t.client_id IS NULL AND t.operator_response='SELF_SERVICE' AND t.client_phone=?))
                 ORDER BY t.created_at DESC
                 LIMIT 15",
                [(int)$client['id'], $client['phone']]
            );
        }

        $reports = $this->query(
            "SELECT r.*, t.reference, t.amount, o.name AS offer_name
             FROM client_transaction_reports r
             JOIN transactions t ON t.id=r.transaction_id
             LEFT JOIN offers o ON o.id=t.offer_id
             WHERE r.client_id=?
             ORDER BY r.updated_at DESC
             LIMIT 20",
            [(int)$client['id']]
        );

        $this->render('support', compact('client', 'recentTransactions', 'reports'));
    }

    public function profile(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $txCount = 0;
        if (!empty($client['phone'])) {
            $txCount = (int)$this->scalar(
                "SELECT COUNT(*) FROM transactions
                 WHERE (client_id=? OR (client_id IS NULL AND operator_response='SELF_SERVICE' AND client_phone=?))
                   AND status='success'
                   AND NOT (client_id IS NULL AND operator_response='SELF_SERVICE')",
                [(int)$client['id'], $client['phone']]
            );
        }
        $this->render('profile', compact('client', 'txCount'));
    }

    public function editProfile(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $action = (string)($_POST['action'] ?? 'info');

            if ($action === 'password') {
                $current = (string)($_POST['current_password'] ?? '');
                $newPass = (string)($_POST['new_password'] ?? '');
                $confirm = (string)($_POST['confirm_password'] ?? '');
                $hash = (string)$this->scalar("SELECT password FROM users WHERE id=?", [$this->clientId]);

                if ($current === '' || !password_verify($current, $hash)) {
                    bossSetFlash('error', 'Mot de passe actuel incorrect.');
                } elseif (strlen($newPass) < 8) {
                    bossSetFlash('error', 'Le nouveau mot de passe doit contenir au moins 8 caractères.');
                } elseif ($newPass !== $confirm) {
                    bossSetFlash('error', 'Les deux mots de passe ne correspondent pas.');
                } else {
                    $stmt = $this->db->prepare("UPDATE users SET password=? WHERE id=?");
                    $stmt->execute([password_hash($newPass, PASSWORD_DEFAULT), $this->clientId]);
                    bossSetFlash('success', 'Mot de passe modifié avec succès.');
                    redirect('/client/profil.php');
                }
            } else {
                $name = trim((string)($_POST['name'] ?? ''));
                $phone = preg_replace('/\s+/', '', trim((string)($_POST['phone'] ?? '')));

                if ($name === '' || mb_strlen($name) > 100) {
                    bossSetFlash('error', 'Veuillez saisir un nom valide.');
                } elseif ($phone === '' || !preg_match('/^\+?[0-9]{8,15}$/', $phone)) {
                    bossSetFlash('error', 'Veuillez saisir un numéro de téléphone valide (8 à 15 chiffres).');
                } else {
                    $stmt = $this->db->prepare("UPDATE users SET name=?, phone=? WHERE id=?");
                    $stmt->execute([$name, $phone, $this->clientId]);
                    Session::set('user_name', $name);
                    bossSetFlash('success', 'Votre profil a été mis à jour.');
                    redirect('/client/profil.php');
                }
            }
            $client = $this->currentClient();
        }

        $this->render('edit-profile', compact('client'));
    }

    public function promoCode(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $prefill = strtoupper(trim((string)($_GET['promo'] ?? '')));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $code = strtoupper(trim((string)($_POST['promo_code'] ?? '')));
            if ($code === '') {
                bossSetFlash('error', 'Veuillez entrer un code promo.');
            } else {
                $partner = $this->findActivePartnerByPromo($code);
                if (!$partner) {
                    bossSetFlash('error', 'Code promo invalide ou partenaire inactif.');
                } else {
                    $subscription = new Subscription($this->db);
                    $partnerBossId = (int)$partner['boss_id'];
                    if (!$subscription->activeForBoss($partnerBossId) || !$subscription->featureEnabledForBoss($partnerBossId, 'client_platform')) {
                        bossSetFlash('error', 'Ce code promo n’est pas éligible à la plateforme Client pour le moment.');
                    } else {
                        $stmt = $this->db->prepare("UPDATE users SET boss_id=?, referred_by_partner_id=? WHERE id=? AND role='client'");
                        $stmt->execute([$partnerBossId, (int)$partner['id'], $this->clientId]);
                        Session::set('boss_id', $partnerBossId);
                        bossSetFlash('success', 'Vous êtes maintenant rattaché au partenaire ' . $partner['name'] . ' !');
                        redirect('/client/code-promo.php');
                    }
                }
            }
            $prefill = $code;
            $client = $this->currentClient();
        }

        $this->render('promo-code', compact('client', 'prefill'));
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

    private function hasPhoneVerifiedColumn(): bool
    {
        try {
            return (bool)$this->db->query("SHOW COLUMNS FROM users LIKE 'phone_verified_at'")->fetch();
        } catch (Throwable $e) {
            return false;
        }
    }

    private function availableClientCompanies(): array
    {
        try {
            $hasBiz = (bool)$this->db->query("SHOW COLUMNS FROM users LIKE 'business_name'")->fetch();
            $selectBiz = $hasBiz ? "u.business_name, u.city" : "NULL AS business_name, NULL AS city";
            $rows = $this->query(
                "SELECT DISTINCT u.id, u.name, {$selectBiz}
                 FROM users u
                 JOIN subscriptions s ON s.boss_id=u.id AND s.status='active' AND s.starts_at<=NOW() AND s.ends_at>NOW()
                 JOIN subscription_plans p ON p.id=s.plan_id AND p.is_active=1
                 WHERE u.role='boss' AND u.is_active=1
                 ORDER BY u.name ASC"
            );
            $sub = new Subscription($this->db);
            return array_values(array_filter($rows, static fn(array $r): bool => $sub->featureEnabledForBoss((int)$r['id'], 'client_platform')));
        } catch (Throwable $e) {
            return [];
        }
    }

    public function register(): void
    {
        if (Auth::check() && Auth::role() === ROLE_CLIENT) {
            redirect('/client/index.php');
        }

        $error = null;
        $step = 'form';
        $name = '';
        $phone = '';
        $selectedBossId = '';
        $companies = $this->availableClientCompanies();
        $promoCode = strtoupper(trim((string)($_GET['promo'] ?? '')));
        $promoPartner = $promoCode !== '' ? $this->findActivePartnerByPromo($promoCode) : null;

        $pending = $_SESSION['_client_reg_otp'] ?? null;
        if (is_array($pending) && ($pending['expires'] ?? 0) > time()) {
            $step = 'otp';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $action = (string)($_POST['action'] ?? 'submit_form');

            if ($action === 'back_to_form') {
                unset($_SESSION['_client_reg_otp']);
                $step = 'form';
                if (is_array($pending)) {
                    $name = (string)($pending['name'] ?? '');
                    $phone = (string)($pending['phone'] ?? '');
                    $promoCode = (string)($pending['promo_code'] ?? '');
                    $selectedBossId = (string)($pending['boss_id'] ?? '');
                }
            } elseif ($action === 'resend_otp' && is_array($pending)) {
                $pending['code'] = (string)random_int(100000, 999999);
                $pending['expires'] = time() + 600;
                $_SESSION['_client_reg_otp'] = $pending;
                $step = 'otp';
            } elseif ($action === 'verify_otp' && is_array($pending) && ($pending['expires'] ?? 0) > time()) {
                $step = 'otp';
                $otpInput = trim((string)($_POST['otp_code'] ?? ''));
                if (!hash_equals((string)$pending['code'], $otpInput)) {
                    $error = 'Code OTP incorrect. Vérifiez les 6 chiffres saisis.';
                } else {
                    try {
                        $cleanDigits = preg_replace('/\D+/', '', (string)$pending['phone']);
                        $syntheticEmail = $cleanDigits . '.' . substr(bin2hex(random_bytes(2)), 0, 4) . '@client.unitflow.ci';
                        if ($this->hasPhoneVerifiedColumn()) {
                            $stmt = $this->db->prepare(
                                "INSERT INTO users (boss_id, referred_by_partner_id, name, email, phone, password, role, is_active, phone_verified_at)
                                 VALUES (?, ?, ?, ?, ?, ?, 'client', 1, NOW())"
                            );
                        } else {
                            $stmt = $this->db->prepare(
                                "INSERT INTO users (boss_id, referred_by_partner_id, name, email, phone, password, role, is_active)
                                 VALUES (?, ?, ?, ?, ?, ?, 'client', 1)"
                            );
                        }
                        $stmt->execute([
                            $pending['boss_id'],
                            $pending['partner_id'],
                            $pending['name'],
                            $syntheticEmail,
                            $pending['phone'],
                            $pending['password_hash'],
                        ]);
                        $userId = (int)$this->db->lastInsertId();
                        unset($_SESSION['_client_reg_otp']);

                        if (session_status() === PHP_SESSION_ACTIVE) {
                            session_regenerate_id(true);
                        }
                        Session::set('user_id', $userId);
                        Session::set('user_role', ROLE_CLIENT);
                        Session::set('user_name', $pending['name']);
                        Session::set('boss_id', $pending['boss_id'] ?? $userId);
                        bossSetFlash('success', 'Bienvenue ' . $pending['name'] . ' ! Votre compte client est prêt.');
                        redirect('/client/index.php');
                    } catch (PDOException $e) {
                        if ($e->getCode() === '23000') {
                            $error = 'Ce numéro de téléphone est déjà associé à un compte.';
                            $step = 'form';
                        } else {
                            error_log('Inscription client échouée: ' . $e->getMessage());
                            $error = 'Impossible de créer le compte pour le moment.';
                        }
                    }
                }
            } else {
                $name = trim((string)($_POST['name'] ?? ''));
                $phone = $this->normalizeCiPhone((string)($_POST['phone'] ?? ''));
                $promoCode = strtoupper(trim((string)($_POST['promo_code'] ?? '')));
                $selectedBossId = trim((string)($_POST['boss_id'] ?? ''));
                $password = (string)($_POST['password'] ?? '');
                $confirm = (string)($_POST['password_confirmation'] ?? '');

                if ($name === '' || mb_strlen($name) > 100) {
                    $error = 'Veuillez saisir votre nom complet.';
                } elseif (!preg_match('/^\+225[0-9]{10}$/', $phone)) {
                    $error = 'Veuillez saisir un numéro Côte d’Ivoire valide (10 chiffres).';
                } elseif (strlen($password) < 6 || $password !== $confirm) {
                    $error = 'Le mot de passe doit contenir au moins 6 caractères et être confirmé à l’identique.';
                } else {
                    $bossId = null;
                    $partnerId = null;
                    if ($promoCode !== '') {
                        $partner = $this->findActivePartnerByPromo($promoCode);
                        if (!$partner) {
                            $error = 'Ce code promo est invalide ou expiré.';
                        } else {
                            $bossId = (int)$partner['boss_id'];
                            $partnerId = (int)$partner['id'];
                        }
                    } elseif ($selectedBossId !== '') {
                        $candidateBossId = filter_var($selectedBossId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
                        $validBossIds = array_map(static fn(array $c): int => (int)$c['id'], $companies);
                        if (!$candidateBossId || !in_array($candidateBossId, $validBossIds, true)) {
                            $error = 'L’entreprise sélectionnée n’est pas disponible.';
                        } else {
                            $bossId = $candidateBossId;
                        }
                    }

                    if ($error === null) {
                        $variants = Auth::phoneVariants($phone);
                        $ph = implode(',', array_fill(0, count($variants), '?'));
                        $dup = $this->queryRow("SELECT id FROM users WHERE phone IN ($ph) LIMIT 1", $variants);
                        if ($dup) {
                            $error = 'Ce numéro de téléphone possède déjà un compte.';
                        } else {
                            $otpCode = (string)random_int(100000, 999999);
                            $_SESSION['_client_reg_otp'] = [
                                'code' => $otpCode,
                                'expires' => time() + 600,
                                'name' => $name,
                                'phone' => $phone,
                                'promo_code' => $promoCode,
                                'boss_id' => $bossId,
                                'partner_id' => $partnerId,
                                'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                            ];
                            $pending = $_SESSION['_client_reg_otp'];
                            $step = 'otp';
                        }
                    }
                }
            }
            $promoPartner = $promoCode !== '' ? $this->findActivePartnerByPromo($promoCode) : null;
        }

        $demoOtp = ($step === 'otp' && is_array($pending)) ? (string)$pending['code'] : null;
        $otpPhone = ($step === 'otp' && is_array($pending)) ? (string)($pending['phone'] ?? '') : '';

        $this->renderAuth('register', compact('error', 'step', 'name', 'phone', 'promoCode', 'promoPartner', 'companies', 'selectedBossId', 'demoOtp', 'otpPhone'));
    }

    public function login(): void
    {
        if (Auth::check()) {
            Auth::redirectToDashboard();
        }

        $error = null;
        $identifier = '';

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $identifier = trim((string)($_POST['identifier'] ?? ''));
            $password = (string)($_POST['password'] ?? '');

            if ($identifier === '' || $password === '') {
                $error = 'Veuillez saisir votre téléphone (ou e-mail) et votre mot de passe.';
            } else {
                if (Auth::attempt($identifier, $password)) {
                    Auth::redirectToDashboard();
                } else {
                    $error = 'Numéro / e-mail ou mot de passe incorrect.';
                }
            }
        }

        $this->renderAuth('login', compact('error', 'identifier'));
    }

    public function forgotPassword(): void
    {
        if (Auth::check() && Auth::role() === ROLE_CLIENT) {
            redirect('/client/index.php');
        }

        $step = 'request';
        $error = null;
        $success = null;
        $identifier = '';

        $pendingReset = $_SESSION['_client_pw_reset'] ?? null;
        if (is_array($pendingReset) && ($pendingReset['expires'] ?? 0) > time()) {
            $step = 'reset';
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $action = (string)($_POST['action'] ?? 'request');

            if ($action === 'reset' && is_array($pendingReset) && ($pendingReset['expires'] ?? 0) > time()) {
                $step = 'reset';
                $codeInput = trim((string)($_POST['reset_code'] ?? ''));
                $newPass = (string)($_POST['new_password'] ?? '');
                $confirm = (string)($_POST['confirm_password'] ?? '');

                if (!hash_equals((string)$pendingReset['code'], $codeInput)) {
                    $error = 'Code de vérification incorrect.';
                } elseif (strlen($newPass) < 8 || $newPass !== $confirm) {
                    $error = 'Le nouveau mot de passe doit contenir au moins 8 caractères et être confirmé.';
                } else {
                    $stmt = $this->db->prepare("UPDATE users SET password=? WHERE id=? AND role='client'");
                    $stmt->execute([password_hash($newPass, PASSWORD_DEFAULT), (int)$pendingReset['user_id']]);
                    unset($_SESSION['_client_pw_reset']);
                    $success = 'Mot de passe réinitialisé avec succès ! Vous pouvez maintenant vous connecter.';
                    $step = 'done';
                }
            } else {
                $identifier = trim((string)($_POST['identifier'] ?? ''));
                $cleanPhone = preg_replace('/\s+/', '', $identifier);
                if ($identifier === '') {
                    $error = 'Veuillez saisir votre e-mail ou numéro de téléphone.';
                } else {
                    $user = $this->queryRow(
                        "SELECT id, name FROM users WHERE (email=? OR phone=?) AND role='client' AND is_active=1 LIMIT 1",
                        [$identifier, $cleanPhone]
                    );
                    if (!$user) {
                        $error = 'Aucun compte client actif trouvé avec cet identifiant.';
                    } else {
                        $code = (string)random_int(100000, 999999);
                        $_SESSION['_client_pw_reset'] = [
                            'user_id' => (int)$user['id'],
                            'code' => $code,
                            'expires' => time() + 600,
                        ];
                        $pendingReset = $_SESSION['_client_pw_reset'];
                        $step = 'reset';
                    }
                }
            }
        }

        $demoCode = is_array($pendingReset) && ($pendingReset['expires'] ?? 0) > time()
            ? (string)$pendingReset['code']
            : null;

        $this->renderAuth('forgot-password', compact('step', 'error', 'success', 'identifier', 'demoCode'));
    }

    public function notifications(): void
    {
        $client = $this->currentClient();
        if (!$client) {
            redirect('/client/login.php');
        }
        $items = $this->buildNotifications($client);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->csrf();
            $seenIds = Session::get('client_seen_notifications', []);
            if (!is_array($seenIds)) {
                $seenIds = [];
            }
            if (isset($_POST['mark_all_read'])) {
                foreach ($items as $item) {
                    $seenIds[$item['id']] = true;
                }
                Session::set('client_seen_notifications', $seenIds);
                bossSetFlash('success', 'Toutes vos notifications ont été marquées comme lues.');
            }
            redirect('/client/notifications.php');
        }

        $this->render('notifications', compact('client', 'items'));
    }

    private function buildNotifications(array $client): array
    {
        $seenIds = Session::get('client_seen_notifications', []);
        if (!is_array($seenIds)) {
            $seenIds = [];
        }
        $items = [];

        if (!empty($client['referred_by_partner_id'])) {
            $id = 'cl-partner-' . $client['referred_by_partner_id'];
            $items[] = [
                'id' => $id,
                'type' => 'info',
                'icon' => 'verified_user',
                'title' => 'Partenaire rattaché',
                'message' => 'Votre compte est associé à ' . ($client['partner_name'] ?: 'votre partenaire') . ' (' . ($client['partner_promo_code'] ?: '') . ').',
                'time' => $client['created_at'],
                'link' => '/client/code-promo.php',
                'read' => !empty($seenIds[$id]),
            ];
        } else {
            $id = 'cl-no-promo-' . $client['id'];
            $items[] = [
                'id' => $id,
                'type' => 'info',
                'icon' => 'confirmation_number',
                'title' => 'Ajoutez un code promo',
                'message' => 'Vous avez un code promo partenaire ? Renseignez-le pour profiter des offres de votre agence.',
                'time' => $client['created_at'],
                'link' => '/client/code-promo.php',
                'read' => !empty($seenIds[$id]),
            ];
        }

        if (!empty($client['phone'])) {
            $subService = new ClientSubscriptionService($this->db);
            $extraCols = $subService->hasWorkflowColumns() ? ", t.refund_reference, t.refunded_at" : "";
            $txs = $this->query(
                "SELECT t.id, t.reference, t.amount, t.client_id, t.operator_response, t.status, t.created_at, o.name AS offer_name, o.operator{$extraCols}
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.client_id=? OR (t.client_id IS NULL AND t.operator_response='SELF_SERVICE' AND t.client_phone=?)
                 ORDER BY t.created_at DESC
                 LIMIT 12",
                [(int)$client['id'], $client['phone']]
            );
            foreach ($txs as $tx) {
                $id = 'cl-tx-' . $tx['id'] . '-' . $tx['status'];
                if (empty($tx['client_id']) && $tx['operator_response'] === 'SELF_SERVICE') {
                    $items[] = [
                        'id' => $id,
                        'type' => 'warning',
                        'icon' => 'info',
                        'title' => 'Ancien achat à vérifier',
                        'message' => 'Le paiement de la transaction ' . $tx['reference'] . ' n’a pas de confirmation Mobile Money dans le système.',
                        'time' => $tx['created_at'],
                        'link' => '/client/transaction-detail.php?id=' . (int)$tx['id'],
                        'read' => !empty($seenIds[$id]),
                    ];
                } elseif ($tx['status'] === 'awaiting_agency') {
                    $items[] = [
                        'id' => $id,
                        'type' => 'warning',
                        'icon' => 'storefront',
                        'title' => 'Action requise • Choisir une agence',
                        'message' => 'Votre paiement de ' . formatMoney($tx['amount']) . ' (' . $tx['reference'] . ') est confirmé. Choisissez une agence disponible pour activer votre forfait.',
                        'time' => $tx['created_at'],
                        'link' => '/client/choisir-agence.php?tx_id=' . (int)$tx['id'],
                        'read' => !empty($seenIds[$id]),
                    ];
                } elseif ($tx['status'] === 'failed_after_payment') {
                    $items[] = [
                        'id' => $id,
                        'type' => 'danger',
                        'icon' => 'currency_exchange',
                        'title' => 'Échoué après paiement • Remboursement lancé',
                        'message' => 'La souscription ' . $tx['reference'] . ' (' . formatMoney($tx['amount']) . ') n’a pas abouti. Le remboursement est en cours.',
                        'time' => $tx['created_at'],
                        'link' => '/client/transaction-detail.php?id=' . (int)$tx['id'],
                        'read' => !empty($seenIds[$id]),
                    ];
                } elseif ($tx['status'] === 'refunded') {
                    $refTxt = !empty($tx['refund_reference']) ? ' (Réf. ' . $tx['refund_reference'] . ')' : '';
                    $items[] = [
                        'id' => $id,
                        'type' => 'info',
                        'icon' => 'assignment_return',
                        'title' => 'Remboursement effectué • ' . formatMoney($tx['amount']),
                        'message' => 'La commande ' . $tx['reference'] . ' a été remboursée' . $refTxt . '.',
                        'time' => !empty($tx['refunded_at']) ? $tx['refunded_at'] : $tx['created_at'],
                        'link' => '/client/transaction-detail.php?id=' . (int)$tx['id'],
                        'read' => !empty($seenIds[$id]),
                    ];
                } elseif ($tx['status'] === 'success') {
                    $items[] = [
                        'id' => $id,
                        'type' => 'success',
                        'icon' => 'check_circle',
                        'title' => 'Achat réussi • ' . ($tx['offer_name'] ?: 'Forfait'),
                        'message' => ($tx['operator'] ? $tx['operator'] . ' • ' : '') . formatMoney($tx['amount']) . ' (' . $tx['reference'] . ').',
                        'time' => $tx['created_at'],
                        'link' => '/client/transaction-detail.php?id=' . (int)$tx['id'],
                        'read' => !empty($seenIds[$id]),
                    ];
                } elseif ($tx['status'] === 'failed') {
                    $items[] = [
                        'id' => $id,
                        'type' => 'danger',
                        'icon' => 'error',
                        'title' => 'Achat non abouti',
                        'message' => 'La commande ' . $tx['reference'] . ' (' . formatMoney($tx['amount']) . ') a échoué.',
                        'time' => $tx['created_at'],
                        'link' => '/client/transaction-detail.php?id=' . (int)$tx['id'],
                        'read' => !empty($seenIds[$id]),
                    ];
                }
            }
        }

        $reports=$this->query("SELECT r.id,r.transaction_id,r.status,r.updated_at,t.reference
            FROM client_transaction_reports r
            JOIN transactions t ON t.id=r.transaction_id
            WHERE r.client_id=?
            ORDER BY r.updated_at DESC LIMIT 10",[(int)$client['id']]);
        foreach ($reports as $report) {
            $id='cl-report-'.$report['id'].'-'.$report['status'];
            $items[]=[
                'id'=>$id,
                'type'=>in_array($report['status'],['resolved','rejected'],true)?'info':'warning',
                'icon'=>$report['status']==='resolved'?'task_alt':'support_agent',
                'title'=>match($report['status']) {
                    'open'=>'Signalement reçu',
                    'in_review'=>'Signalement en cours de traitement',
                    'resolved'=>'Réponse à votre signalement',
                    'rejected'=>'Signalement clôturé',
                    default=>'Mise à jour de votre signalement',
                },
                'message'=>'Suivi de la transaction '.$report['reference'].'.',
                'time'=>$report['updated_at'],
                'link'=>'/client/transaction-detail.php?id='.(int)$report['transaction_id'],
                'read'=>!empty($seenIds[$id]),
            ];
        }

        usort($items, static fn(array $a, array $b): int => strcmp((string)$b['time'], (string)$a['time']));
        return $items;
    }

    private function countUnreadNotifications(array $client): int
    {
        $count = 0;
        foreach ($this->buildNotifications($client) as $item) {
            if (empty($item['read'])) {
                $count++;
            }
        }
        return $count;
    }

    private function findActivePartnerByPromo(string $code): ?array
    {
        return $this->queryRow(
            "SELECT id, boss_id, name, promo_code FROM users WHERE promo_code=? AND role='partenaire' AND is_active=1 LIMIT 1",
            [$code]
        );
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
