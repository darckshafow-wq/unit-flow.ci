<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/Subscription.php';

class Transaction
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    public function recentForBoss(int $bossId, int $limit = 8): array
    {
        $sql="SELECT t.*,u.name AS partner_name,o.name AS offer_name
                                    FROM transactions t
                                    LEFT JOIN users u ON u.id=t.partner_id
                                    LEFT JOIN offers o ON o.id=t.offer_id
                                    WHERE t.boss_id=?";
        $params=[$bossId];
        $historyDays=(new Subscription($this->db))->historyDaysForBoss($bossId);
        if ($historyDays>0) {
            $sql.=" AND t.created_at>=?";
            $params[]=(new DateTimeImmutable('today'))->modify('-'.($historyDays-1).' days')->format('Y-m-d 00:00:00');
        }
        $sql.=" ORDER BY t.created_at DESC LIMIT ?";
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(1, $bossId, PDO::PARAM_INT);
        if ($historyDays>0) {
            $stmt->bindValue(2,$params[1]);
            $stmt->bindValue(3,$limit,PDO::PARAM_INT);
        } else {
            $stmt->bindValue(2,$limit,PDO::PARAM_INT);
        }
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function filterForBoss(int $bossId, string $status = '', string $phone = '', string $partner = '', string $operator = '', string $from = '', string $to = ''): array
    {
        $sql = "SELECT t.*,u.name AS partner_name,u.commission_rate,u.commission_fixed_amount,o.name AS offer_name,o.operator
                FROM transactions t
                LEFT JOIN users u ON u.id=t.partner_id
                LEFT JOIN offers o ON o.id=t.offer_id
                WHERE t.boss_id=?";
        $params = [$bossId];
        $historyDays=(new Subscription($this->db))->historyDaysForBoss($bossId);
        if ($historyDays>0) {
            $sql.=" AND t.created_at>=?";
            $params[]=(new DateTimeImmutable('today'))->modify('-'.($historyDays-1).' days')->format('Y-m-d 00:00:00');
        }
        if ($status !== '') {
            $sql .= " AND t.status=?";
            $params[] = $status;
        }
        if ($phone !== '') {
            $sql .= " AND (t.client_phone LIKE ? OR t.reference LIKE ? OR u.name LIKE ?)";
            $params[] = "%{$phone}%";
            $params[] = "%{$phone}%";
            $params[] = "%{$phone}%";
        }
        if ($partner !== '') {
            $sql .= " AND t.partner_id=?";
            $params[] = (int)$partner;
        }
        if ($operator !== '') {
            $sql .= " AND o.operator=?";
            $params[] = $operator;
        }
        if ($from !== '') {
            $sql .= " AND DATE(t.created_at)>=?";
            $params[] = $from;
        }
        if ($to !== '') {
            $sql .= " AND DATE(t.created_at)<=?";
            $params[] = $to;
        }
        $sql .= " ORDER BY t.created_at DESC LIMIT 500";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
