<?php
require_once __DIR__ . '/../core/Database.php';

class BossAccount
{
    private PDO $db;

    public function __construct(?PDO $db=null)
    {
        $this->db=$db ?? Database::getInstance()->getConnection();
    }

    public function ensure(int $bossId): void
    {
        $stmt=$this->db->prepare("INSERT IGNORE INTO boss_accounts (boss_id,balance)
            SELECT id,0 FROM users WHERE id=? AND role='boss'");
        $stmt->execute([$bossId]);
    }

    public function summary(int $bossId): array
    {
        $this->ensure($bossId);
        $stmt=$this->db->prepare("SELECT a.balance,COALESCE(limits.daily_allocated,0) AS daily_allocated,
                CAST(a.balance AS SIGNED)-CAST(COALESCE(limits.daily_allocated,0) AS SIGNED) AS available_to_allocate
            FROM boss_accounts a
            LEFT JOIN (
                SELECT boss_id,SUM(daily_limit) AS daily_allocated
                FROM partner_ceilings GROUP BY boss_id
            ) limits ON limits.boss_id=a.boss_id
            WHERE a.boss_id=?");
        $stmt->execute([$bossId]);
        $summary=$stmt->fetch();
        return $summary ?: ['balance'=>0,'daily_allocated'=>0,'available_to_allocate'=>0];
    }

    /**
     * Calcule l'état d'alerte automatique de solde (critique / bas < 20 % / normal).
     */
    public function alertSummary(int $bossId): array
    {
        $summary = $this->summary($bossId);
        $balance = (int)$summary['balance'];
        $dailyAllocated = (int)$summary['daily_allocated'];
        $referenceThreshold = max(50000, $dailyAllocated);

        $minOfferCost = 0;
        try {
            $stmt = $this->db->prepare(
                "SELECT MIN(o.operator_price)
                 FROM boss_offers bo
                 JOIN offers o ON o.id=bo.offer_id
                 WHERE bo.boss_id=? AND bo.is_active=1 AND o.is_active=1"
            );
            $stmt->execute([$bossId]);
            $minCost = $stmt->fetchColumn();
            $minOfferCost = $minCost !== false && $minCost !== null ? (int)$minCost : 0;
        } catch (Throwable $e) {
            $minOfferCost = 0;
        }

        $percentRemaining = $referenceThreshold > 0
            ? min(100, (int)round(($balance * 100) / $referenceThreshold))
            : 100;

        $criticalThreshold = max(2500, (int)round($referenceThreshold * 0.05), $minOfferCost);
        $lowThreshold = (int)round($referenceThreshold * 0.20);

        if ($balance <= 0 || $balance < $criticalThreshold) {
            return [
                'level' => 'critical',
                'title' => $balance <= 0 ? 'Solde Agence épuisé (0 FCFA)' : 'Solde Agence critique',
                'message' => 'Solde actuel : ' . number_format($balance, 0, ',', ' ') . ' FCFA. Rechargez immédiatement pour éviter le blocage des souscriptions.',
                'balance' => $balance,
                'reference_threshold' => $referenceThreshold,
                'percent_remaining' => $percentRemaining,
            ];
        }

        if ($balance < $lowThreshold) {
            return [
                'level' => 'low',
                'title' => 'Solde Agence bas (' . $percentRemaining . '% du seuil)',
                'message' => 'Solde actuel : ' . number_format($balance, 0, ',', ' ') . ' FCFA (inférieur à 20% du seuil de ' . number_format($referenceThreshold, 0, ',', ' ') . ' FCFA). Pensez à recharger.',
                'balance' => $balance,
                'reference_threshold' => $referenceThreshold,
                'percent_remaining' => $percentRemaining,
            ];
        }

        return [
            'level' => 'ok',
            'title' => null,
            'message' => null,
            'balance' => $balance,
            'reference_threshold' => $referenceThreshold,
            'percent_remaining' => $percentRemaining,
        ];
    }

    public function movements(int $bossId,int $limit=100): array
    {
        $stmt=$this->db->prepare("SELECT m.*,u.name AS partner_name,t.reference
            FROM account_movements m
            LEFT JOIN users u ON u.id=m.partner_id
            LEFT JOIN transactions t ON t.id=m.transaction_id
            WHERE m.boss_id=? ORDER BY m.id DESC LIMIT ?");
        $stmt->bindValue(1,$bossId,PDO::PARAM_INT);
        $stmt->bindValue(2,$limit,PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function recharge(int $bossId,int $amount,string $paymentMethod,string $note): void
    {
        if ($amount<1 || !in_array($paymentMethod,['Wave','Orange Money','MTN Money','Moov Money','Espèces','Virement','Autre'],true)
            || strlen($note)>255) {
            throw new InvalidArgumentException('Données de recharge invalides.');
        }

        $this->db->beginTransaction();
        try {
            $this->ensure($bossId);
            $stmt=$this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=? FOR UPDATE");
            $stmt->execute([$bossId]);
            $balance=$stmt->fetchColumn();
            if ($balance===false) {
                throw new RuntimeException('Compte général introuvable pour ce Boss.');
            }
            if ($amount>PHP_INT_MAX-(int)$balance) {
                throw new InvalidArgumentException('Le solde maximal du Compte Général serait dépassé.');
            }
            $newBalance=(int)$balance+$amount;
            $stmt=$this->db->prepare("UPDATE boss_accounts SET balance=? WHERE boss_id=?");
            $stmt->execute([$newBalance,$bossId]);
            $stmt=$this->db->prepare("INSERT INTO account_movements
                (boss_id,type,amount,balance_after,payment_method,note)
                VALUES (?,'recharge',?,?,?,?)");
            $stmt->execute([$bossId,$amount,$newBalance,$paymentMethod,$note!==''?$note:null]);
            $this->db->commit();
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function debitForTransaction(int $bossId,int $partnerId,int $transactionId,int $cost,string $note): int
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('Le débit doit être exécuté dans la transaction de vente.');
        }
        if ($cost<0) {
            throw new InvalidArgumentException('Le coût de transaction ne peut pas être négatif.');
        }
        if ($cost>0) {
            $stmt=$this->db->prepare("UPDATE boss_accounts SET balance=balance-?
                WHERE boss_id=? AND balance>=?");
            $stmt->execute([$cost,$bossId,$cost]);
            if ($stmt->rowCount()!==1) {
                throw new DomainException('Solde du Compte Général insuffisant.');
            }
        }
        $stmt=$this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=?");
        $stmt->execute([$bossId]);
        $balance=(int)$stmt->fetchColumn();
        $stmt=$this->db->prepare("INSERT INTO account_movements
            (boss_id,type,amount,balance_after,partner_id,transaction_id,note)
            VALUES (?,'debit',?,?,?,?,?)");
        $stmt->execute([$bossId,$cost,$balance,$partnerId,$transactionId,$note!==''?$note:null]);
        return $balance;
    }

    public function creditAdjustmentForTransaction(int $bossId,int $partnerId,int $transactionId,int $amount,string $note): int
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('L’ajustement doit être exécuté dans une transaction SQL.');
        }
        if ($amount<0) {
            throw new InvalidArgumentException('Le montant d’ajustement ne peut pas être négatif.');
        }
        if ($amount>0) {
            $stmt=$this->db->prepare("UPDATE boss_accounts SET balance=balance+? WHERE boss_id=?");
            $stmt->execute([$amount,$bossId]);
        }
        $stmt=$this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=?");
        $stmt->execute([$bossId]);
        $balance=(int)$stmt->fetchColumn();
        $stmt=$this->db->prepare("INSERT INTO account_movements
            (boss_id,type,amount,balance_after,partner_id,transaction_id,note)
            VALUES (?,'adjustment',?,?,?,?,?)");
        $stmt->execute([$bossId,$amount,$balance,$partnerId,$transactionId,$note!==''?$note:null]);
        return $balance;
    }
}
