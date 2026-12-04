<?php
require_once __DIR__ . '/../core/Database.php';

class Cash
{
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getInstance()->getConnection(); }

    public function forBoss(int $bossId): array
    {
        $stmt = $this->db->prepare("SELECT c.*,u.name AS partner_name FROM cash_closures c
                                    JOIN users u ON u.id=c.partner_id
                                    WHERE c.boss_id=? ORDER BY c.created_at DESC");
        $stmt->execute([$bossId]);
        return $stmt->fetchAll();
    }

    public function validate(int $bossId, int $cashId, string $notes): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE cash_closures
             SET status='validated',
                 validated_at=NOW(),
                 notes=CASE WHEN ? <> '' THEN ? ELSE notes END
             WHERE id=? AND boss_id=? AND status <> 'validated'"
        );
        return $stmt->execute([$notes, $notes, $cashId, $bossId]) && $stmt->rowCount() > 0;
    }

    public function markLate(int $bossId, int $cashId): bool
    {
        $stmt = $this->db->prepare("UPDATE cash_closures SET status='closed',notes=CONCAT(COALESCE(notes,''),' | Marquée en retard') WHERE id=? AND boss_id=? AND status <> 'validated'");
        return $stmt->execute([$cashId,$bossId]) && $stmt->rowCount() > 0;
    }

    public function validateAllConforming(int $bossId): int
    {
        $stmt = $this->db->prepare("UPDATE cash_closures
                                    SET status='validated', validated_at=NOW(),
                                        notes=CASE WHEN COALESCE(notes,'')='' THEN 'Validation globale conforme' ELSE CONCAT(notes,' | Validation globale conforme') END
                                    WHERE boss_id=? AND status<> 'validated' AND ABS(COALESCE(total_amount,0)-COALESCE(amount_collected,0))=0");
        $stmt->execute([$bossId]);
        return $stmt->rowCount();
    }
}
