<?php
require_once __DIR__ . '/../core/Database.php';

class Subscription
{
    public const FREE_PLAN_CODE = 'frere';

    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    public function currentForBoss(int $bossId): ?array
    {
        $stmt = $this->db->prepare("SELECT s.*,p.name,p.code,p.max_partners,p.max_transactions_month,
                    p.price_trial,p.trial_days,p.price_weekly,p.price_monthly,p.price_quarterly,p.price_yearly,
                    p.has_client_platform,p.features,p.is_active AS plan_is_active
                FROM subscriptions s JOIN subscription_plans p ON p.id=s.plan_id
                WHERE s.boss_id=? ORDER BY s.starts_at DESC,s.id DESC LIMIT 1");
        $stmt->execute([$bossId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function activeForBoss(int $bossId, bool $forUpdate = false): ?array
    {
        $sql = "SELECT s.*,p.name,p.code,p.max_partners,p.max_transactions_month,
                    p.price_trial,p.trial_days,p.price_weekly,p.price_monthly,p.price_quarterly,p.price_yearly,
                    p.has_client_platform,p.features,p.is_active AS plan_is_active
                FROM subscriptions s JOIN subscription_plans p ON p.id=s.plan_id
                WHERE s.boss_id=? AND s.status='active' AND p.is_active=1
                    AND s.starts_at<=NOW() AND s.ends_at>NOW()
                ORDER BY s.starts_at DESC,s.id DESC LIMIT 1";
        if ($forUpdate) {
            $sql .= " FOR UPDATE";
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$bossId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function allActivePlans(): array
    {
        $rows = $this->db->query(
            "SELECT id,name,code,max_partners,max_transactions_month,price_trial,trial_days,
                    price_weekly,price_monthly,price_quarterly,price_yearly,has_client_platform,features
             FROM subscription_plans
             WHERE is_active=1
             ORDER BY price_monthly ASC, id ASC"
        )->fetchAll();

        foreach ($rows as &$row) {
            $row['features'] = $this->decodeFeatures($row['features'] ?? null);
        }
        unset($row);
        return $rows;
    }

    public function accessForBoss(int $bossId): array
    {
        $activeSubscription = $this->activeForBoss($bossId);
        $subscription = $activeSubscription ?? $this->currentForBoss($bossId);
        $writable = $activeSubscription !== null;
        if ($subscription !== null) {
            $subscription['features'] = $this->decodeFeatures($subscription['features'] ?? null);
        }
        return [
            'subscription' => $subscription,
            'writable' => $writable,
            'reason' => $subscription === null
                ? 'Aucun abonnement n’est affecté à ce compte.'
                : 'L’abonnement est expiré, pas encore actif ou son plan est désactivé.',
        ];
    }

    public function usageForBoss(int $bossId): array
    {
        $access = $this->accessForBoss($bossId);
        $sub = $access['subscription'];

        $partnersCount = 0;
        $txMonthCount = 0;
        try {
            $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE boss_id=? AND role='partenaire'");
            $stmt->execute([$bossId]);
            $partnersCount = (int)$stmt->fetchColumn();

            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM transactions
                 WHERE boss_id=? AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')
                   AND created_at<DATE_ADD(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 1 MONTH)"
            );
            $stmt->execute([$bossId]);
            $txMonthCount = (int)$stmt->fetchColumn();
        } catch (Throwable $e) {
            // Keep 0 on transient read failure
        }

        $partnersLimit = $sub ? (int)$sub['max_partners'] : 0;
        $txLimit = $sub ? (int)$sub['max_transactions_month'] : 0;
        $partnersReached = $sub !== null && $partnersLimit > 0 && $partnersCount >= $partnersLimit;
        $txReached = $sub !== null && $txLimit > 0 && $txMonthCount >= $txLimit;

        $daysRemaining = null;
        $expiryAlert = null;
        if (!$access['writable']) {
            $expiryAlert = 'expired';
            $daysRemaining = 0;
        } elseif ($sub && !empty($sub['ends_at'])) {
            $now = new DateTimeImmutable('now');
            $end = new DateTimeImmutable((string)$sub['ends_at']);
            $diffSeconds = $end->getTimestamp() - $now->getTimestamp();
            $daysRemaining = max(0, (int)ceil($diffSeconds / 86400));
            if ($daysRemaining <= 3) {
                $expiryAlert = 'critical';
            } elseif ($daysRemaining <= 7) {
                $expiryAlert = 'warning';
            }
        }

        return [
            'writable' => $access['writable'],
            'partners_count' => $partnersCount,
            'partners_limit' => $partnersLimit,
            'partners_reached' => $partnersReached,
            'transactions_month' => $txMonthCount,
            'transactions_limit' => $txLimit,
            'transactions_reached' => $txReached,
            'days_remaining' => $daysRemaining,
            'expiry_alert' => $expiryAlert,
        ];
    }

    public function activateOrUpgrade(int $bossId, int $planId, string $period, string $paymentMethod = 'Wave'): array
    {
        $allowedPeriods = ['trial', 'monthly', 'quarterly', 'yearly'];
        if (!in_array($period, $allowedPeriods, true)) {
            throw new InvalidArgumentException('Durée d’abonnement invalide.');
        }

        $stmt = $this->db->prepare("SELECT * FROM subscription_plans WHERE id=? AND is_active=1 LIMIT 1");
        $stmt->execute([$planId]);
        $plan = $stmt->fetch();
        if (!$plan) {
            throw new DomainException('Le plan sélectionné est introuvable ou désactivé.');
        }

        $price = match ($period) {
            'trial' => (int)($plan['price_trial'] ?? 0),
            'monthly' => (int)($plan['price_monthly'] ?? 0),
            'quarterly' => (int)($plan['price_quarterly'] ?? 0),
            'yearly' => (int)($plan['price_yearly'] ?? 0),
        };
        if ($period !== 'trial' && $price <= 0 && (int)($plan['price_monthly'] ?? 0) > 0) {
            $price = match ($period) {
                'quarterly' => (int)round((int)$plan['price_monthly'] * 3 * 0.9),
                'yearly' => (int)round((int)$plan['price_monthly'] * 12 * 0.8),
                default => (int)$plan['price_monthly'],
            };
        }

        $this->db->beginTransaction();
        try {
            $currentActive = $this->activeForBoss($bossId, true);
            $now = new DateTimeImmutable('now');
            $isRenewal = $currentActive && (int)$currentActive['plan_id'] === (int)$plan['id'];
            $isUpgrade = $currentActive && (int)$currentActive['plan_id'] !== (int)$plan['id'];

            if ($isRenewal && !empty($currentActive['ends_at'])) {
                $baseStart = new DateTimeImmutable((string)$currentActive['ends_at']);
                if ($baseStart < $now) {
                    $baseStart = $now;
                }
            } else {
                $baseStart = $now;
            }

            $endsAt = match ($period) {
                'trial' => $baseStart->modify('+' . max(1, (int)($plan['trial_days'] ?? 15)) . ' days'),
                'monthly' => $baseStart->modify('+1 month'),
                'quarterly' => $baseStart->modify('+3 months'),
                'yearly' => $baseStart->modify('+1 year'),
            };

            $prorataCredit = 0;
            if ($isUpgrade && !empty($currentActive['ends_at']) && !empty($currentActive['starts_at'])) {
                $oldTotalSec = max(1, strtotime((string)$currentActive['ends_at']) - strtotime((string)$currentActive['starts_at']));
                $oldRemSec = max(0, strtotime((string)$currentActive['ends_at']) - $now->getTimestamp());
                $oldPrice = (int)($currentActive['price_monthly'] ?? 0);
                if ($oldPrice > 0) {
                    $prorataCredit = (int)round($oldPrice * ($oldRemSec / $oldTotalSec));
                }
            }

            $stmt = $this->db->prepare("UPDATE subscriptions SET status='cancelled' WHERE boss_id=? AND status='active'");
            $stmt->execute([$bossId]);

            $startsStr = $isRenewal && $currentActive ? (string)$currentActive['starts_at'] : $now->format('Y-m-d H:i:s');
            $endsStr = $endsAt->format('Y-m-d H:i:s');

            $stmt = $this->db->prepare(
                "INSERT INTO subscriptions (boss_id, plan_id, period, starts_at, ends_at, status)
                 VALUES (?, ?, ?, ?, ?, 'active')"
            );
            $stmt->execute([$bossId, (int)$plan['id'], $period, $startsStr, $endsStr]);

            $finalPaid = max(0, $price - $prorataCredit);
            $actionLabel = $isRenewal ? 'Renouvellement' : ($isUpgrade ? 'Upgrade' : 'Activation');
            $logStmt = $this->db->prepare(
                "INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)"
            );
            $logStmt->execute([
                $bossId,
                'subscription_' . strtolower($actionLabel),
                $actionLabel . ' plan ' . $plan['name'] . ' (' . $period . ') via ' . $paymentMethod . ' — ' . $finalPaid . ' FCFA',
                $_SERVER['REMOTE_ADDR'] ?? null,
            ]);

            $this->db->commit();
            return [
                'action' => $actionLabel,
                'plan_name' => $plan['name'],
                'period' => $period,
                'amount_paid' => $finalPaid,
                'prorata_credit' => $prorataCredit,
                'ends_at' => $endsStr,
            ];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function featureEnabledForBoss(int $bossId, string $feature, bool $default = false): bool
    {
        $subscription = $this->activeForBoss($bossId);
        if (!$subscription || (int)$subscription['plan_is_active'] !== 1) {
            return false;
        }
        $features = $this->decodeFeatures($subscription['features'] ?? null);
        if ($feature === 'client_platform') {
            return (bool)($features[$feature] ?? $subscription['has_client_platform'] ?? $default);
        }
        return (bool)($features[$feature] ?? $default);
    }

    public function featureValueForBoss(int $bossId, string $feature, $default = null)
    {
        $subscription = $this->activeForBoss($bossId);
        if (!$subscription || (int)$subscription['plan_is_active'] !== 1) {
            return $default;
        }
        $features = $this->decodeFeatures($subscription['features'] ?? null);
        return $features[$feature] ?? $default;
    }

    public function assertWritable(int $bossId, bool $forUpdate = false): array
    {
        $subscription = $this->activeForBoss($bossId, $forUpdate);
        if (!$subscription) {
            throw new DomainException('Abonnement inactif ou expiré. Le compte est en lecture seule : activez ou renouvelez votre formule.');
        }
        $subscription['features'] = $this->decodeFeatures($subscription['features'] ?? null);
        return $subscription;
    }

    public function assertPartnerCapacity(int $bossId): void
    {
        $subscription = $this->assertWritable($bossId, true);
        $limit = (int)$subscription['max_partners'];
        if ($limit === 0) {
            return;
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM users WHERE boss_id=? AND role='partenaire'");
        $stmt->execute([$bossId]);
        if ((int)$stmt->fetchColumn() >= $limit) {
            throw new DomainException('La limite de partenaires de votre plan ' . $subscription['name'] . ' est atteinte. Passez à un plan supérieur.');
        }
    }

    public function assertTransactionCapacity(int $bossId): void
    {
        $subscription = $this->assertWritable($bossId, true);
        $limit = (int)$subscription['max_transactions_month'];
        if ($limit === 0) {
            return;
        }
        $stmt = $this->db->prepare("SELECT COUNT(*) FROM transactions
            WHERE boss_id=? AND created_at>=DATE_FORMAT(CURDATE(),'%Y-%m-01')
                AND created_at<DATE_ADD(DATE_FORMAT(CURDATE(),'%Y-%m-01'),INTERVAL 1 MONTH)");
        $stmt->execute([$bossId]);
        if ((int)$stmt->fetchColumn() >= $limit) {
            throw new DomainException('La limite mensuelle de transactions de votre plan ' . $subscription['name'] . ' est atteinte. Contactez le Boss pour faire évoluer votre abonnement.');
        }
    }

    public function historyDaysForBoss(int $bossId): int
    {
        return max(0, (int)$this->featureValueForBoss($bossId, 'history_days', 0));
    }

    private function decodeFeatures($features): array
    {
        if (is_array($features)) {
            return $features;
        }
        if (!is_string($features) || $features === '') {
            return [];
        }
        $decoded = json_decode($features, true);
        return is_array($decoded) ? $decoded : [];
    }
}
