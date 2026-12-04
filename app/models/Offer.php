<?php
require_once __DIR__ . '/../core/Database.php';

class Offer
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    public function forBoss(int $bossId): array
    {
        $stmt = $this->db->prepare("SELECT o.id,o.name,o.description,o.operator,o.type,o.operator_price,o.is_active AS global_is_active,
                    COALESCE(bo.sale_price,o.operator_price) AS sale_price,
                    CASE WHEN o.is_active=1 THEN COALESCE(bo.is_active,0) ELSE 0 END AS is_active,
                    COALESCE(bo.sort_order,o.sort_order) AS sort_order,
                    COALESCE(stats.sales,0) AS sales,
                    COALESCE(stats.volume,0) AS volume,
                    COALESCE(stats.gross_margin,0) AS gross_margin,
                    COALESCE(commission_stats.commissions,0) AS commissions
                FROM offers o
                LEFT JOIN boss_offers bo ON bo.offer_id=o.id AND bo.boss_id=?
                LEFT JOIN (
                    SELECT offer_id,COUNT(*) AS sales,SUM(amount) AS volume,
                        SUM(CAST(amount AS SIGNED)-CAST(cost AS SIGNED)) AS gross_margin
                    FROM transactions
                    WHERE boss_id=? AND status='success' AND created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)
                    GROUP BY offer_id
                ) stats ON stats.offer_id=o.id
                LEFT JOIN (
                    SELECT t.offer_id,SUM(c.amount) AS commissions
                    FROM commissions c JOIN transactions t ON t.id=c.transaction_id
                    WHERE c.boss_id=? AND t.status='success' AND t.created_at>=DATE_SUB(NOW(),INTERVAL 30 DAY)
                    GROUP BY t.offer_id
                ) commission_stats ON commission_stats.offer_id=o.id
                ORDER BY COALESCE(bo.sort_order,o.sort_order),o.operator,o.name");
        $stmt->execute([$bossId,$bossId,$bossId]);
        return $stmt->fetchAll();
    }

    public function activeForPartner(int $partnerId): array
    {
        $stmt=$this->db->prepare("SELECT o.id,o.name,o.description,o.operator,o.type,o.operator_price,o.is_active AS global_is_active,
                    bo.sale_price AS price,o.operator_price AS cost,bo.sort_order
            FROM users p
            JOIN boss_offers bo ON bo.boss_id=p.boss_id
            JOIN offers o ON o.id=bo.offer_id
            WHERE p.id=? AND p.role='partenaire' AND p.is_active=1
                AND o.is_active=1 AND bo.is_active=1
            ORDER BY o.operator,bo.sort_order,o.name");
        $stmt->execute([$partnerId]);
        return $stmt->fetchAll();
    }

    public function activeForClient(?int $bossId): array
    {
        if ($bossId !== null && $bossId > 0) {
            $stmt = $this->db->prepare(
                "SELECT o.id, o.name, o.description, o.operator, o.type,
                        bo.sale_price AS price, o.operator_price AS cost, bo.sort_order
                 FROM boss_offers bo
                 JOIN offers o ON o.id=bo.offer_id
                 WHERE bo.boss_id=? AND o.is_active=1 AND bo.is_active=1
                 ORDER BY bo.sort_order, o.operator, o.name"
            );
            $stmt->execute([$bossId]);
            return $stmt->fetchAll();
        }
        $stmt = $this->db->query(
            "SELECT o.id, o.name, o.description, o.operator, o.type,
                    o.operator_price AS price, o.operator_price AS cost, o.sort_order
             FROM offers o
             WHERE o.is_active=1
             ORDER BY o.sort_order, o.operator, o.name"
        );
        return $stmt->fetchAll();
    }

    public function findForClient(?int $bossId, int $offerId): ?array
    {
        if ($bossId !== null && $bossId > 0) {
            $stmt = $this->db->prepare(
                "SELECT o.id, o.name, o.description, o.operator, o.type,
                        bo.sale_price AS price, o.operator_price AS cost
                 FROM boss_offers bo
                 JOIN offers o ON o.id=bo.offer_id
                 WHERE bo.boss_id=? AND o.id=? AND o.is_active=1 AND bo.is_active=1
                 LIMIT 1"
            );
            $stmt->execute([$bossId, $offerId]);
            $offer = $stmt->fetch();
            return $offer ?: null;
        }
        $stmt = $this->db->prepare(
            "SELECT o.id, o.name, o.description, o.operator, o.type,
                    o.operator_price AS price, o.operator_price AS cost
             FROM offers o
             WHERE o.id=? AND o.is_active=1
             LIMIT 1"
        );
        $stmt->execute([$offerId]);
        $offer = $stmt->fetch();
        return $offer ?: null;
    }

    public function findForBoss(int $bossId, int $offerId): ?array
    {
        $stmt=$this->db->prepare("SELECT o.id,o.name,o.operator,o.type,o.operator_price,o.is_active AS global_is_active,
                    bo.sale_price AS price,o.operator_price AS cost,bo.is_active,bo.sort_order
            FROM offers o LEFT JOIN boss_offers bo ON bo.offer_id=o.id AND bo.boss_id=?
            WHERE o.id=?");
        $stmt->execute([$bossId,$offerId]);
        $offer=$stmt->fetch();
        return $offer ?: null;
    }

    public function configureForBoss(int $bossId, int $offerId, int $salePrice, int $sortOrder): bool
    {
        $globalOffer=$this->findGlobal($offerId);
        if (!$globalOffer || !(bool)$globalOffer['is_active']) return false;
        $stmt=$this->db->prepare("INSERT INTO boss_offers (boss_id,offer_id,sale_price,is_active,sort_order)
            SELECT ?,o.id,?,0,? FROM offers o WHERE o.id=? AND o.is_active=1
            ON DUPLICATE KEY UPDATE sale_price=VALUES(sale_price),sort_order=VALUES(sort_order)");
        return $stmt->execute([$bossId,$salePrice,$sortOrder,$offerId]);
    }

    public function setBossOfferActive(int $bossId, int $offerId, bool $isActive): bool
    {
        if ($isActive) {
            $globalOffer=$this->findGlobal($offerId);
            if (!$globalOffer || !(bool)$globalOffer['is_active']) return false;
            $stmt=$this->db->prepare("INSERT INTO boss_offers (boss_id,offer_id,sale_price,is_active,sort_order)
                SELECT ?,o.id,o.operator_price,1,o.sort_order FROM offers o WHERE o.id=? AND o.is_active=1
                ON DUPLICATE KEY UPDATE is_active=1");
            $stmt->execute([$bossId,$offerId]);
            return true;
        }

        $stmt=$this->db->prepare("UPDATE boss_offers bo JOIN offers o ON o.id=bo.offer_id
            SET bo.is_active=0 WHERE bo.boss_id=? AND bo.offer_id=?");
        $stmt->execute([$bossId,$offerId]);
        return true;
    }

    public function findGlobal(int $offerId): ?array
    {
        $stmt=$this->db->prepare("SELECT * FROM offers WHERE id=?");
        $stmt->execute([$offerId]);
        $offer=$stmt->fetch();
        return $offer ?: null;
    }

    public function allGlobal(): array
    {
        $stmt=$this->db->query("SELECT o.*,
                (SELECT COUNT(*) FROM boss_offers bo WHERE bo.offer_id=o.id AND bo.is_active=1) AS active_bosses,
                (SELECT COUNT(*) FROM transactions t WHERE t.offer_id=o.id AND t.status='success') AS sales,
                (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.offer_id=o.id AND t.status='success') AS volume
            FROM offers o ORDER BY o.sort_order,o.operator,o.name");
        return $stmt->fetchAll();
    }

    public function createGlobal(string $name, string $description, string $operator, string $type, int $operatorPrice, int $sortOrder): bool
    {
        $stmt=$this->db->prepare("INSERT INTO offers (name,description,operator,type,operator_price,is_active,sort_order)
            VALUES (?,?,?,?,?,1,?)");
        return $stmt->execute([$name,$description!==''?$description:null,$operator,$type,$operatorPrice,$sortOrder]);
    }

    public function updateGlobal(int $offerId, string $name, string $description, string $operator, string $type, int $operatorPrice, int $sortOrder): bool
    {
        $stmt=$this->db->prepare("UPDATE offers SET name=?,description=?,operator=?,type=?,operator_price=?,sort_order=? WHERE id=?");
        $stmt->execute([$name,$description!==''?$description:null,$operator,$type,$operatorPrice,$sortOrder,$offerId]);
        return $stmt->rowCount()>0 || $this->existsGlobal($offerId);
    }

    public function setGlobalActive(int $offerId, bool $isActive): bool
    {
        $stmt=$this->db->prepare("UPDATE offers SET is_active=? WHERE id=?");
        $stmt->execute([$isActive?1:0,$offerId]);
        return $stmt->rowCount()>0 || $this->existsGlobal($offerId);
    }

    private function existsGlobal(int $offerId): bool
    {
        $stmt=$this->db->prepare("SELECT 1 FROM offers WHERE id=?");
        $stmt->execute([$offerId]);
        return (bool)$stmt->fetchColumn();
    }
}
