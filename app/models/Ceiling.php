<?php
require_once __DIR__ . '/../core/Database.php';

class Ceiling
{
    private PDO $db;
    public function __construct(?PDO $db = null) { $this->db = $db ?? Database::getInstance()->getConnection(); }

    public function forBoss(int $bossId): array
    {
        $stmt = $this->db->prepare("SELECT u.id, u.name, u.is_active, c.daily_limit, c.monthly_limit, c.used_today, c.used_month,
                                           (SELECT COUNT(*) FROM users cl WHERE cl.role='client' AND cl.referred_by_partner_id=u.id) AS clients_count
                                    FROM users u
                                    JOIN partner_ceilings c ON c.partner_id=u.id
                                    WHERE u.boss_id=? AND u.role='partenaire'
                                    ORDER BY u.name");
        $stmt->execute([$bossId]);
        return $stmt->fetchAll();
    }

    public function update(int $bossId, int $partnerId, int $dailyLimit, int $monthlyLimit): bool
    {
        $stmt = $this->db->prepare("UPDATE partner_ceilings SET daily_limit=?,monthly_limit=? WHERE partner_id=? AND boss_id=?");
        return $stmt->execute([$dailyLimit,$monthlyLimit,$partnerId,$bossId]);
    }

    public function resetExpiredCounters(): int
    {
        $daily = $this->db->exec("UPDATE partner_ceilings SET used_today=0,last_daily_reset_date=CURDATE()
                                   WHERE last_daily_reset_date IS NULL OR last_daily_reset_date < CURDATE()");
        $monthly = $this->db->exec("UPDATE partner_ceilings SET used_month=0,last_monthly_reset_date=DATE_FORMAT(CURDATE(),'%Y-%m-01')
                                     WHERE last_monthly_reset_date IS NULL OR last_monthly_reset_date < DATE_FORMAT(CURDATE(),'%Y-%m-01')");
        return (int)($daily + $monthly);
    }
}
