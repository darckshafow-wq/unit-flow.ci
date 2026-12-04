<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/../core/Validator.php';

class TransactionService
{
    private PDO $db;
    public function __construct(?PDO $db=null) { $this->db=$db ?? Database::getInstance()->getConnection(); }

    /**
     * Valide la correspondance entre le numéro bénéficiaire et l'opérateur de l'offre.
     */
    public function assertPhoneMatchesOperator(string $phone, string $offerOperator): void
    {
        $check = Validator::validatePhoneMatchesOperator($phone, $offerOperator);
        if (!$check['valid']) {
            throw new DomainException((string)$check['message']);
        }
    }

    public function generateCommission(int $transactionId): bool
    {
        $stmt=$this->db->prepare("SELECT t.boss_id,t.partner_id,t.amount,u.commission_rate,u.commission_fixed_amount,t.status
                                  FROM transactions t JOIN users u ON u.id=t.partner_id
                                  WHERE t.id=? AND u.role='partenaire' AND t.partner_id<>t.boss_id");
        $stmt->execute([$transactionId]);
        $transaction=$stmt->fetch();
        if (!$transaction || $transaction['status'] !== 'success') return false;
        $amount=(int)$transaction['commission_fixed_amount']+
               (int)round(((int)$transaction['amount']*(float)$transaction['commission_rate'])/100);
        $stmt=$this->db->prepare("INSERT INTO commissions (boss_id,partner_id,transaction_id,amount,status)
                                  VALUES (?,?,?,?,'pending')");
        return $stmt->execute([$transaction['boss_id'],$transaction['partner_id'],$transactionId,$amount]);
    }
}
