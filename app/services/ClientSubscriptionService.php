<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Validator.php';
require_once __DIR__ . '/../models/Offer.php';
require_once __DIR__ . '/../models/BossAccount.php';
require_once __DIR__ . '/../models/Subscription.php';
require_once __DIR__ . '/TransactionService.php';
require_once __DIR__ . '/GatewayService.php';

class ClientSubscriptionService
{
    private PDO $db;
    private ?bool $workflowColumnsExist = null;
    private ?bool $extendedUserColsExist = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    public function hasWorkflowColumns(): bool
    {
        if ($this->workflowColumnsExist === null) {
            try {
                $this->workflowColumnsExist = (bool)$this->db->query("SHOW COLUMNS FROM transactions LIKE 'payment_status'")->fetch();
            } catch (Throwable $e) {
                $this->workflowColumnsExist = false;
            }
        }
        return $this->workflowColumnsExist;
    }

    private function hasExtendedUserColumns(): bool
    {
        if ($this->extendedUserColsExist === null) {
            try {
                $this->extendedUserColsExist = (bool)$this->db->query("SHOW COLUMNS FROM users LIKE 'business_name'")->fetch();
            } catch (Throwable $e) {
                $this->extendedUserColsExist = false;
            }
        }
        return $this->extendedUserColsExist;
    }

    public function getAgencyInfo(int $bossId): ?array
    {
        if ($bossId <= 0) {
            return null;
        }
        $cols = $this->hasExtendedUserColumns()
            ? "u.id, u.name, u.business_name, u.city, u.phone"
            : "u.id, u.name, NULL AS business_name, NULL AS city, u.phone";
        $stmt = $this->db->prepare("SELECT {$cols} FROM users u WHERE u.id=? AND u.role='boss' AND u.is_active=1 LIMIT 1");
        $stmt->execute([$bossId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $row['agency_name'] = trim((string)($row['business_name'] ?? '')) !== ''
            ? (string)$row['business_name']
            : (string)$row['name'];
        return $row;
    }

    /**
     * Évalue si une agence (Boss) est capable de traiter immédiatement une offre donnée.
     *
     * @return array{capable:bool,boss_id:int,agency_name:string,city:?string,sale_price:int,cost:int,balance:int,reason:?string,offer:?array}
     */
    public function evaluateAgencyCapability(int $bossId, int $offerId, bool $forUpdate = false): array
    {
        $agency = $this->getAgencyInfo($bossId);
        if (!$agency) {
            return [
                'capable' => false,
                'boss_id' => $bossId,
                'agency_name' => 'Agence indisponible',
                'city' => null,
                'sale_price' => 0,
                'cost' => 0,
                'balance' => 0,
                'reason' => 'Agence introuvable ou inactive.',
                'offer' => null,
            ];
        }

        $sub = new Subscription($this->db);
        $activeSub = $sub->activeForBoss($bossId, $forUpdate);
        if (!$activeSub || !$sub->featureEnabledForBoss($bossId, 'client_platform')) {
            return [
                'capable' => false,
                'boss_id' => $bossId,
                'agency_name' => $agency['agency_name'],
                'city' => $agency['city'] ?? null,
                'sale_price' => 0,
                'cost' => 0,
                'balance' => 0,
                'reason' => 'L’abonnement de cette agence n’inclut pas la plateforme client actuellement.',
                'offer' => null,
            ];
        }

        $maxTx = (int)($activeSub['max_transactions_month'] ?? 0);
        if ($maxTx > 0) {
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM transactions
                 WHERE boss_id=? AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')
                   AND created_at<DATE_ADD(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 1 MONTH)"
            );
            $stmt->execute([$bossId]);
            if ((int)$stmt->fetchColumn() >= $maxTx) {
                return [
                    'capable' => false,
                    'boss_id' => $bossId,
                    'agency_name' => $agency['agency_name'],
                    'city' => $agency['city'] ?? null,
                    'sale_price' => 0,
                    'cost' => 0,
                    'balance' => 0,
                    'reason' => 'Cette agence a atteint son quota mensuel de transactions.',
                    'offer' => null,
                ];
            }
        }

        $sqlOffer = "SELECT o.id, o.name, o.description, o.operator, o.type,
                            bo.sale_price AS price, o.operator_price AS cost
                     FROM boss_offers bo
                     JOIN offers o ON o.id=bo.offer_id
                     WHERE bo.boss_id=? AND o.id=? AND o.is_active=1 AND bo.is_active=1
                     LIMIT 1" . ($forUpdate ? ' FOR UPDATE' : '');
        $stmt = $this->db->prepare($sqlOffer);
        $stmt->execute([$bossId, $offerId]);
        $offer = $stmt->fetch() ?: null;
        if (!$offer) {
            return [
                'capable' => false,
                'boss_id' => $bossId,
                'agency_name' => $agency['agency_name'],
                'city' => $agency['city'] ?? null,
                'sale_price' => 0,
                'cost' => 0,
                'balance' => 0,
                'reason' => 'Cette offre est momentanément désactivée chez cette agence.',
                'offer' => null,
            ];
        }

        $salePrice = (int)$offer['price'];
        $cost = (int)$offer['cost'];

        $account = new BossAccount($this->db);
        if (!$forUpdate) {
            $account->ensure($bossId);
        }
        $sqlBal = "SELECT balance FROM boss_accounts WHERE boss_id=?" . ($forUpdate ? ' FOR UPDATE' : '');
        $stmt = $this->db->prepare($sqlBal);
        $stmt->execute([$bossId]);
        $balanceRaw = $stmt->fetchColumn();
        $balance = $balanceRaw === false ? 0 : (int)$balanceRaw;

        if ($balance < $cost) {
            return [
                'capable' => false,
                'boss_id' => $bossId,
                'agency_name' => $agency['agency_name'],
                'city' => $agency['city'] ?? null,
                'sale_price' => $salePrice,
                'cost' => $cost,
                'balance' => $balance,
                'reason' => 'Agence en rupture de solde pour traiter cette offre.',
                'offer' => $offer,
            ];
        }

        return [
            'capable' => true,
            'boss_id' => $bossId,
            'agency_name' => $agency['agency_name'],
            'city' => $agency['city'] ?? null,
            'sale_price' => $salePrice,
            'cost' => $cost,
            'balance' => $balance,
            'reason' => null,
            'offer' => $offer,
        ];
    }

    /**
     * Liste toutes les agences capables de traiter l'offre immédiatement.
     */
    public function findCapableAgencies(int $offerId, ?int $excludeBossId = null, ?int $maxSalePrice = null): array
    {
        $cols = $this->hasExtendedUserColumns()
            ? "u.id, u.name, u.business_name, u.city"
            : "u.id, u.name, NULL AS business_name, NULL AS city";

        $stmt = $this->db->prepare(
            "SELECT DISTINCT {$cols}, bo.sale_price, o.operator_price AS cost, COALESCE(ba.balance, 0) AS balance
             FROM users u
             JOIN subscriptions s ON s.boss_id=u.id AND s.status='active' AND s.starts_at<=NOW() AND s.ends_at>NOW()
             JOIN subscription_plans p ON p.id=s.plan_id AND p.is_active=1
             JOIN boss_offers bo ON bo.boss_id=u.id AND bo.offer_id=? AND bo.is_active=1
             JOIN offers o ON o.id=bo.offer_id AND o.is_active=1
             LEFT JOIN boss_accounts ba ON ba.boss_id=u.id
             WHERE u.role='boss' AND u.is_active=1 AND COALESCE(ba.balance, 0) >= o.operator_price
             ORDER BY bo.sale_price ASC, COALESCE(ba.balance, 0) DESC, u.id ASC"
        );
        $stmt->execute([$offerId]);
        $candidates = $stmt->fetchAll();

        $capable = [];
        foreach ($candidates as $cand) {
            $bId = (int)$cand['id'];
            if ($excludeBossId !== null && $bId === $excludeBossId) {
                continue;
            }
            $eval = $this->evaluateAgencyCapability($bId, $offerId, false);
            if ($eval['capable'] && ($maxSalePrice === null || $eval['sale_price'] <= $maxSalePrice)) {
                $capable[] = [
                    'boss_id' => $bId,
                    'agency_name' => $eval['agency_name'],
                    'city' => $eval['city'],
                    'sale_price' => $eval['sale_price'],
                    'cost' => $eval['cost'],
                ];
            }
        }
        return $capable;
    }

    /**
     * Lance la vérification, le paiement Mobile Money, puis le traitement de la souscription
     * en gérant les éventualités A, B, C et D.
     */
    public function initiateAndProcess(
        array $client,
        int $offerId,
        string $rawPhone,
        int $chosenBossId,
        string $paymentMethod,
        bool $simulatePostPayFailure = false
    ): array {
        $clientId = (int)$client['id'];
        $sponsorBossId = !empty($client['boss_id']) ? (int)$client['boss_id'] : 0;
        $referredPartnerId = !empty($client['referred_by_partner_id']) ? (int)$client['referred_by_partner_id'] : 0;

        $phoneClean = preg_replace('/[\s-]+/', '', trim($rawPhone));
        if (!Validator::isValidCiPhoneFormat($phoneClean)) {
            throw new DomainException('Veuillez saisir un numéro Côte d’Ivoire valide (10 chiffres).');
        }
        $localDigits = Validator::extractCiLocalDigits($phoneClean);
        $normalizedPhone = '+225' . $localDigits;

        $offerModel = new Offer($this->db);
        $globalOffer = $offerModel->findGlobal($offerId);
        if (!$globalOffer || !(bool)$globalOffer['is_active']) {
            throw new DomainException('Cette offre n’est plus disponible.');
        }

        (new TransactionService($this->db))->assertPhoneMatchesOperator($normalizedPhone, (string)$globalOffer['operator']);

        $allowedMethods = ['Wave', 'Orange Money', 'MTN MoMo', 'Moov Money'];
        if (!in_array($paymentMethod, $allowedMethods, true)) {
            $paymentMethod = 'Wave';
        }

        $targetBossId = $chosenBossId > 0 ? $chosenBossId : $sponsorBossId;
        if ($targetBossId <= 0) {
            throw new DomainException('Veuillez sélectionner une agence disponible pour finaliser votre souscription.');
        }

        $gateway = new GatewayService();
        $isSandbox = !$gateway->isConfigured();
        if ($isSandbox && (getenv('APP_ENV') ?: 'local') === 'production') {
            throw new DomainException('Le prestataire de paiement Mobile Money n’est pas encore configuré en production.');
        }

        // Prix affiché à facturer pour le paiement initial
        $targetEval = $this->evaluateAgencyCapability($targetBossId, $offerId, false);
        $salePrice = $targetEval['sale_price'] > 0
            ? $targetEval['sale_price']
            : (int)($globalOffer['operator_price'] ?? 0);
        $operatorCost = $targetEval['cost'] > 0
            ? $targetEval['cost']
            : (int)($globalOffer['operator_price'] ?? 0);

        $reference = 'CL-' . date('YmdHis') . '-' . str_pad((string)random_int(1, 9999), 4, '0', STR_PAD_LEFT);
        $txPartnerId = ($referredPartnerId > 0 && $targetBossId === $sponsorBossId)
            ? $referredPartnerId
            : $targetBossId;

        // 1. Créer la transaction en statut initial 'pending'
        $txId = $this->insertInitialTransaction(
            $reference,
            $targetBossId,
            $txPartnerId,
            $clientId,
            $offerId,
            $normalizedPhone,
            $salePrice,
            $operatorCost,
            $paymentMethod
        );

        // 2. Paiement Mobile Money & Vérification du paiement
        $paymentRef = ($isSandbox ? 'MM-SBX-' : 'MM-GW-') . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        if ($gateway->isConfigured()) {
            $payRes = $gateway->post('payments/mobile-money', [
                'reference' => $reference,
                'amount' => $salePrice,
                'phone' => $normalizedPhone,
                'method' => $paymentMethod,
            ]);
            if (empty($payRes['success'])) {
                $errMsg = (string)($payRes['error'] ?? 'Le paiement Mobile Money a échoué ou a été annulé.');
                $this->markTransactionStatus($txId, TRANSACTION_FAILED, 'unpaid', null, null, $errMsg, 'PAYMENT_FAILED');
                return [
                    'outcome' => 'payment_failed',
                    'success' => false,
                    'transaction_id' => $txId,
                    'reference' => $reference,
                    'offer_id' => $offerId,
                    'offer_name' => $globalOffer['name'],
                    'operator' => $globalOffer['operator'],
                    'client_phone' => $normalizedPhone,
                    'amount' => $salePrice,
                    'payment_method' => $paymentMethod,
                    'message' => $errMsg,
                ];
            }
            if (!empty($payRes['payment_reference'])) {
                $paymentRef = (string)$payRes['payment_reference'];
            }
        }

        // Paiement confirmé !
        $this->markPaymentPaid($txId, $paymentRef);

        // 3. Vérification de la capacité de l'agence & exécution atomique (Éventualités A, B, C, D)
        return $this->attemptFulfillment(
            $txId,
            $clientId,
            $targetBossId,
            $sponsorBossId,
            $referredPartnerId,
            $offerId,
            $normalizedPhone,
            $paymentMethod,
            $paymentRef,
            $simulatePostPayFailure,
            $isSandbox
        );
    }

    /**
     * Éventualité B : finaliser une transaction déjà payée avec une nouvelle agence capable.
     */
    public function fulfillWithSelectedAgency(int $txId, int $clientId, int $newBossId): array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, o.name AS offer_name, o.operator
             FROM transactions t
             LEFT JOIN offers o ON o.id=t.offer_id
             WHERE t.id=? AND t.client_id=?
             LIMIT 1"
        );
        $stmt->execute([$txId, $clientId]);
        $tx = $stmt->fetch();
        if (!$tx || $tx['status'] !== TRANSACTION_AWAITING_AGENCY) {
            throw new DomainException('Cette transaction n’est plus en attente de choix d’agence.');
        }

        $clientStmt = $this->db->prepare("SELECT boss_id, referred_by_partner_id FROM users WHERE id=? LIMIT 1");
        $clientStmt->execute([$clientId]);
        $cl = $clientStmt->fetch() ?: ['boss_id' => 0, 'referred_by_partner_id' => 0];

        $gateway = new GatewayService();
        $isSandbox = !$gateway->isConfigured();
        $paymentRef = (string)($tx['payment_reference'] ?? ('MM-' . $tx['reference']));

        return $this->attemptFulfillment(
            $txId,
            $clientId,
            $newBossId,
            (int)($cl['boss_id'] ?? 0),
            (int)($cl['referred_by_partner_id'] ?? 0),
            (int)$tx['offer_id'],
            (string)$tx['client_phone'],
            (string)$tx['payment_method'],
            $paymentRef,
            false,
            $isSandbox
        );
    }

    /**
     * Rembourser une transaction en attente d'agence de façon atomique (anti double-remboursement).
     */
    public function refundAwaitingTransaction(int $txId, int $clientId, string $reason = 'Aucune agence disponible — remboursement demandé'): array
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                "SELECT t.*, o.name AS offer_name, o.operator
                 FROM transactions t
                 LEFT JOIN offers o ON o.id=t.offer_id
                 WHERE t.id=? AND t.client_id=?
                 FOR UPDATE"
            );
            $stmt->execute([$txId, $clientId]);
            $tx = $stmt->fetch();
            if (!$tx || !in_array($tx['status'], [TRANSACTION_AWAITING_AGENCY, TRANSACTION_FAILED_AFTER_PAYMENT], true)) {
                throw new DomainException('Cette transaction a déjà été traitée ou remboursée.');
            }
            if ($this->hasWorkflowColumns() && ($tx['payment_status'] ?? '') === 'refunded') {
                throw new DomainException('Cette transaction a déjà été remboursée.');
            }

            if ($this->hasWorkflowColumns()) {
                $this->db->prepare(
                    "UPDATE transactions SET status=?, payment_status='refund_pending', failure_reason=? WHERE id=?"
                )->execute([TRANSACTION_FAILED_AFTER_PAYMENT, $reason, $txId]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }

        return $this->executeRefund(
            $txId,
            (string)$tx['reference'],
            (int)$tx['offer_id'],
            (string)($tx['offer_name'] ?? 'Forfait'),
            (string)($tx['operator'] ?? ''),
            (string)$tx['client_phone'],
            (int)$tx['amount'],
            (string)$tx['payment_method'],
            (string)($tx['payment_reference'] ?? ''),
            $reason
        );
    }

    private function attemptFulfillment(
        int $txId,
        int $clientId,
        int $bossId,
        int $sponsorBossId,
        int $referredPartnerId,
        int $offerId,
        string $phone,
        string $paymentMethod,
        string $paymentRef,
        bool $simulatePostPayFailure,
        bool $isSandbox
    ): array {
        $this->db->beginTransaction();
        try {
            $txStmt = $this->db->prepare("SELECT * FROM transactions WHERE id=? AND client_id=? FOR UPDATE");
            $txStmt->execute([$txId, $clientId]);
            $tx = $txStmt->fetch();
            if (!$tx) {
                throw new DomainException('Transaction introuvable.');
            }
            if ($tx['status'] === TRANSACTION_SUCCESS) {
                $this->db->commit();
                $offer = (new Offer($this->db))->findGlobal($offerId);
                return [
                    'outcome' => 'success',
                    'success' => true,
                    'transaction_id' => $txId,
                    'reference' => $tx['reference'],
                    'offer_id' => $offerId,
                    'offer_name' => $offer['name'] ?? 'Forfait',
                    'operator' => $offer['operator'] ?? '',
                    'client_phone' => $phone,
                    'amount' => (int)$tx['amount'],
                    'payment_method' => $paymentMethod,
                    'payment_reference' => $paymentRef,
                    'agency_name' => ($this->getAgencyInfo($bossId)['agency_name'] ?? 'Agence'),
                    'sandbox_mode' => $isSandbox,
                    'message' => 'Achat confirmé ! Votre forfait a été activé.',
                ];
            }

            (new BossAccount($this->db))->ensure($bossId);
            $eval = $this->evaluateAgencyCapability($bossId, $offerId, true);

            if (!$eval['capable']) {
                // Éventualité B : l'agence ne peut pas traiter -> marquer en attente de choix d'agence sans repayer
                $reason = (string)($eval['reason'] ?: 'Agence momentanément indisponible');
                if ($this->hasWorkflowColumns()) {
                    $upd = $this->db->prepare(
                        "UPDATE transactions
                         SET status=?, payment_status='paid', failure_reason=?, operator_response='AWAITING_AGENCY'
                         WHERE id=?"
                    );
                    $upd->execute([TRANSACTION_AWAITING_AGENCY, $reason, $txId]);
                } else {
                    $upd = $this->db->prepare(
                        "UPDATE transactions SET status='pending', operator_response='AWAITING_AGENCY' WHERE id=?"
                    );
                    $upd->execute([$txId]);
                }
                $this->db->commit();

                $globalOffer = (new Offer($this->db))->findGlobal($offerId);
                return [
                    'outcome' => 'awaiting_agency',
                    'success' => false,
                    'transaction_id' => $txId,
                    'reference' => $tx['reference'],
                    'offer_id' => $offerId,
                    'offer_name' => $globalOffer['name'] ?? 'Forfait',
                    'operator' => $globalOffer['operator'] ?? '',
                    'client_phone' => $phone,
                    'amount' => (int)$tx['amount'],
                    'payment_method' => $paymentMethod,
                    'payment_reference' => $paymentRef,
                    'reason' => $reason,
                    'capable_agencies' => $this->findCapableAgencies($offerId, $bossId, (int)$tx['amount']),
                    'message' => 'Paiement confirmé ! Votre agence habituelle est actuellement indisponible (' . $reason . '). Choisissez une autre agence disponible pour activer votre forfait.',
                ];
            }

            $offer = $eval['offer'];
            $paidAmount = (int)$tx['amount'];
            if ($paidAmount > 0 && (int)$eval['sale_price'] > $paidAmount) {
                throw new DomainException('Le tarif de cette agence dépasse le montant déjà payé. Choisissez une autre agence.');
            }
            $salePrice = $paidAmount > 0 ? $paidAmount : (int)$eval['sale_price'];
            $operatorCost = (int)$eval['cost'];
            $txPartnerId = ($referredPartnerId > 0 && $bossId === $sponsorBossId)
                ? $referredPartnerId
                : $bossId;

            // Vérification d'activation auprès du fournisseur / passerelle
            $activationOk = true;
            $activationErr = '';
            $gateway = new GatewayService();
            if ($gateway->isConfigured()) {
                $gwRes = $gateway->post('subscriptions/activate', [
                    'reference' => $tx['reference'],
                    'operator' => $offer['operator'],
                    'offer_id' => $offerId,
                    'phone' => $phone,
                    'cost' => $operatorCost,
                ]);
                if (empty($gwRes['success'])) {
                    $activationOk = false;
                    $activationErr = (string)($gwRes['error'] ?? 'Échec d’activation auprès de l’opérateur.');
                }
            } elseif ($simulatePostPayFailure) {
                $activationOk = false;
                $activationErr = 'L’opérateur n’a pas pu activer le forfait après le paiement.';
            }

            if (!$activationOk) {
                // Éventualité D : Échec après paiement -> Statut failed_after_payment puis remboursement
                if ($this->hasWorkflowColumns()) {
                    $upd = $this->db->prepare(
                        "UPDATE transactions
                         SET status=?, payment_status='refund_pending', failure_reason=?, operator_response='FAILED_AFTER_PAYMENT'
                         WHERE id=?"
                    );
                    $upd->execute([TRANSACTION_FAILED_AFTER_PAYMENT, $activationErr, $txId]);
                } else {
                    $upd = $this->db->prepare(
                        "UPDATE transactions SET status='failed', operator_response='FAILED_AFTER_PAYMENT' WHERE id=?"
                    );
                    $upd->execute([$txId]);
                }
                $this->db->commit();

                return $this->executeRefund(
                    $txId,
                    (string)$tx['reference'],
                    $offerId,
                    (string)$offer['name'],
                    (string)$offer['operator'],
                    $phone,
                    (int)$tx['amount'],
                    $paymentMethod,
                    $paymentRef,
                    $activationErr
                );
            }

            // Éventualité A / C : Débit du Boss & validation finale
            $account = new BossAccount($this->db);
            $account->debitForTransaction(
                $bossId,
                $txPartnerId,
                $txId,
                $operatorCost,
                'Souscription client ' . $tx['reference']
            );

            $opResp = $isSandbox ? 'SELF_SERVICE_SANDBOX' : 'SELF_SERVICE_GATEWAY';
            if ($this->hasWorkflowColumns()) {
                $upd = $this->db->prepare(
                    "UPDATE transactions
                     SET boss_id=?, partner_id=?, amount=?, cost=?, status=?, payment_status='paid',
                         failure_reason=NULL, operator_response=?, executed_at=NOW()
                     WHERE id=?"
                );
                $upd->execute([$bossId, $txPartnerId, $salePrice, $operatorCost, TRANSACTION_SUCCESS, $opResp, $txId]);
            } else {
                $upd = $this->db->prepare(
                    "UPDATE transactions
                     SET boss_id=?, partner_id=?, amount=?, cost=?, status=?, operator_response=?, executed_at=NOW()
                     WHERE id=?"
                );
                $upd->execute([$bossId, $txPartnerId, $salePrice, $operatorCost, TRANSACTION_SUCCESS, $opResp, $txId]);
            }

            if ($referredPartnerId > 0 && $bossId === $sponsorBossId) {
                (new TransactionService($this->db))->generateCommission($txId);
            }

            $this->db->commit();

            return [
                'outcome' => 'success',
                'success' => true,
                'transaction_id' => $txId,
                'reference' => $tx['reference'],
                'offer_id' => $offerId,
                'offer_name' => $offer['name'],
                'operator' => $offer['operator'],
                'client_phone' => $phone,
                'amount' => $salePrice,
                'payment_method' => $paymentMethod,
                'payment_reference' => $paymentRef,
                'agency_name' => $eval['agency_name'],
                'sandbox_mode' => $isSandbox,
                'executed_at' => date('Y-m-d H:i:s'),
                'message' => 'Achat confirmé ! Votre forfait a été activé par ' . $eval['agency_name'] . '.',
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function executeRefund(
        int $txId,
        string $reference,
        int $offerId,
        string $offerName,
        string $operator,
        string $phone,
        int $amount,
        string $paymentMethod,
        string $paymentRef,
        string $failureReason
    ): array {
        $gateway = new GatewayService();
        $refundRef = 'RFD-' . strtoupper(substr(bin2hex(random_bytes(4)), 0, 8));

        if ($gateway->isConfigured()) {
            $rfRes = $gateway->post('payments/refund', [
                'reference' => $reference,
                'payment_reference' => $paymentRef,
                'amount' => $amount,
                'phone' => $phone,
                'reason' => $failureReason,
            ]);
            if (empty($rfRes['success'])) {
                $this->markTransactionStatus(
                    $txId,
                    TRANSACTION_FAILED_AFTER_PAYMENT,
                    'refund_pending',
                    $paymentRef,
                    null,
                    $failureReason,
                    'FAILED_AFTER_PAYMENT'
                );
                return [
                    'outcome' => 'failed_after_payment',
                    'success' => false,
                    'transaction_id' => $txId,
                    'reference' => $reference,
                    'offer_id' => $offerId,
                    'offer_name' => $offerName,
                    'operator' => $operator,
                    'client_phone' => $phone,
                    'amount' => $amount,
                    'payment_method' => $paymentMethod,
                    'payment_reference' => $paymentRef,
                    'failure_reason' => $failureReason,
                    'message' => 'Paiement confirmé mais l’activation du forfait a échoué. Le remboursement est en cours de traitement.',
                ];
            }
            if (!empty($rfRes['refund_reference'])) {
                $refundRef = (string)$rfRes['refund_reference'];
            }
        }

        $this->markTransactionStatus(
            $txId,
            TRANSACTION_REFUNDED,
            'refunded',
            $paymentRef,
            $refundRef,
            $failureReason,
            'REFUNDED'
        );

        return [
            'outcome' => 'refunded',
            'success' => false,
            'transaction_id' => $txId,
            'reference' => $reference,
            'offer_id' => $offerId,
            'offer_name' => $offerName,
            'operator' => $operator,
            'client_phone' => $phone,
            'amount' => $amount,
            'payment_method' => $paymentMethod,
            'payment_reference' => $paymentRef,
            'refund_reference' => $refundRef,
            'failure_reason' => $failureReason,
            'executed_at' => date('Y-m-d H:i:s'),
            'message' => 'La souscription n’a pas abouti après le paiement. Votre remboursement (' . $refundRef . ') a été effectué automatiquement.',
        ];
    }

    private function insertInitialTransaction(
        string $reference,
        int $bossId,
        int $partnerId,
        int $clientId,
        int $offerId,
        string $phone,
        int $amount,
        int $cost,
        string $paymentMethod
    ): int {
        if ($this->hasWorkflowColumns()) {
            $stmt = $this->db->prepare(
                "INSERT INTO transactions
                 (reference,boss_id,partner_id,client_id,offer_id,client_phone,amount,cost,payment_method,payment_status,status,operator_response)
                 VALUES (?,?,?,?,?,?,?,?,?,'unpaid','pending','CHECKOUT_INIT')"
            );
            $stmt->execute([$reference, $bossId, $partnerId, $clientId, $offerId, $phone, $amount, $cost, $paymentMethod]);
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO transactions
                 (reference,boss_id,partner_id,client_id,offer_id,client_phone,amount,cost,payment_method,status,operator_response)
                 VALUES (?,?,?,?,?,?,?,?,?,'pending','CHECKOUT_INIT')"
            );
            $stmt->execute([$reference, $bossId, $partnerId, $clientId, $offerId, $phone, $amount, $cost, $paymentMethod]);
        }
        return (int)$this->db->lastInsertId();
    }

    private function markPaymentPaid(int $txId, string $paymentRef): void
    {
        if ($this->hasWorkflowColumns()) {
            $stmt = $this->db->prepare(
                "UPDATE transactions SET payment_status='paid', payment_reference=?, operator_response='PAYMENT_VERIFIED' WHERE id=?"
            );
            $stmt->execute([$paymentRef, $txId]);
        }
    }

    private function markTransactionStatus(
        int $txId,
        string $status,
        string $paymentStatus,
        ?string $paymentRef,
        ?string $refundRef,
        ?string $failureReason,
        string $opResp
    ): void {
        if ($this->hasWorkflowColumns()) {
            $stmt = $this->db->prepare(
                "UPDATE transactions
                 SET status=?, payment_status=?, payment_reference=COALESCE(?, payment_reference),
                     refund_reference=?, failure_reason=?, operator_response=?,
                     refunded_at = CASE WHEN ? = 'refunded' THEN NOW() ELSE refunded_at END
                 WHERE id=?"
            );
            $stmt->execute([$status, $paymentStatus, $paymentRef, $refundRef, $failureReason, $opResp, $status, $txId]);
        } else {
            $legacyStatus = match ($status) {
                TRANSACTION_REFUNDED, TRANSACTION_FAILED_AFTER_PAYMENT => TRANSACTION_FAILED,
                TRANSACTION_AWAITING_AGENCY => TRANSACTION_PENDING,
                default => $status,
            };
            $stmt = $this->db->prepare("UPDATE transactions SET status=?, operator_response=? WHERE id=?");
            $stmt->execute([$legacyStatus, $opResp, $txId]);
        }
    }
}
