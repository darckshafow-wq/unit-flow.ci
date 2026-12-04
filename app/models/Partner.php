<?php
require_once __DIR__ . '/../core/Database.php';
require_once __DIR__ . '/BossAccount.php';
require_once __DIR__ . '/Subscription.php';

class Partner
{
    private PDO $db;
    private ?bool $hasPartnerStatusCol = null;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    public function hasPartnerStatusColumn(): bool
    {
        if ($this->hasPartnerStatusCol === null) {
            try {
                $driver = (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
                if ($driver === 'sqlite') {
                    $cols = $this->db->query("PRAGMA table_info(users)")->fetchAll();
                    $this->hasPartnerStatusCol = false;
                    foreach ($cols as $col) {
                        if (($col['name'] ?? '') === 'partner_status') {
                            $this->hasPartnerStatusCol = true;
                            break;
                        }
                    }
                } else {
                    $this->hasPartnerStatusCol = (bool)$this->db->query("SHOW COLUMNS FROM users LIKE 'partner_status'")->fetch();
                }
            } catch (Throwable $e) {
                $this->hasPartnerStatusCol = false;
            }
        }
        return $this->hasPartnerStatusCol;
    }

    public function findByBoss(int $bossId, string $search = ''): array
    {
        $sql = "SELECT u.*,c.daily_limit,c.monthly_limit,c.used_today,c.used_month,
                       (SELECT COUNT(*) FROM transactions t WHERE t.partner_id=u.id) AS transaction_count,
                       (SELECT COALESCE(SUM(t.amount),0) FROM transactions t WHERE t.partner_id=u.id AND t.status='success') AS transaction_volume
                FROM users u LEFT JOIN partner_ceilings c ON c.partner_id=u.id
                WHERE u.role='partenaire' AND u.boss_id=?";
        $params = [$bossId];
        if ($search !== '') {
            $needle = "%{$search}%";
            $sql .= " AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ? OR u.promo_code LIKE ?)";
            $params = [$bossId, $needle, $needle, $needle, $needle];
        }
        $sql .= " ORDER BY u.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function find(int $bossId, int $partnerId): ?array
    {
        $stmt = $this->db->prepare("SELECT u.*,c.daily_limit,c.monthly_limit,c.used_today,c.used_month
                                    FROM users u LEFT JOIN partner_ceilings c ON c.partner_id=u.id
                                    WHERE u.id=? AND u.boss_id=? AND u.role='partenaire'");
        $stmt->execute([$partnerId,$bossId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function setActive(int $bossId, int $partnerId, bool $active): bool
    {
        return $this->setStatus($bossId, $partnerId, $active ? 'active' : 'suspended');
    }

    /**
     * Met à jour le statut d'un partenaire : 'active', 'suspended' (temporaire) ou 'disabled' (définitif).
     */
    public function setStatus(int $bossId, int $partnerId, string $status): bool
    {
        if (!in_array($status, ['active', 'suspended', 'disabled'], true)) {
            return false;
        }
        $partner = $this->find($bossId, $partnerId);
        if (!$partner) {
            return false;
        }
        if (($partner['partner_status'] ?? '') === 'disabled' && $status !== 'disabled') {
            throw new DomainException('Ce partenaire a été désactivé définitivement et ne peut plus être réactivé.');
        }

        $isActive = $status === 'active' ? 1 : 0;
        if ($this->hasPartnerStatusColumn()) {
            $stmt = $this->db->prepare("UPDATE users SET is_active=?, partner_status=? WHERE id=? AND boss_id=? AND role='partenaire'");
            $ok = $stmt->execute([$isActive, $status, $partnerId, $bossId]);
        } else {
            $stmt = $this->db->prepare("UPDATE users SET is_active=? WHERE id=? AND boss_id=? AND role='partenaire'");
            $ok = $stmt->execute([$isActive, $partnerId, $bossId]);
        }

        if ($ok && $isActive === 1) {
            $exists = $this->db->prepare("SELECT 1 FROM partner_ceilings WHERE partner_id=? LIMIT 1");
            $exists->execute([$partnerId]);
            if (!$exists->fetchColumn()) {
                $this->db->prepare("INSERT INTO partner_ceilings (partner_id,boss_id,daily_limit,monthly_limit) VALUES (?, ?, 0, 0)")
                    ->execute([$partnerId, $bossId]);
            }
        }
        return $ok;
    }

    public function updateInfo(int $bossId, int $partnerId, array $data): bool
    {
        $stmt = $this->db->prepare("UPDATE users SET name=?,email=?,phone=?,commission_rate=?,commission_fixed_amount=? WHERE id=? AND boss_id=? AND role='partenaire'");
        return $stmt->execute([
            trim((string)$data['name']),
            trim((string)$data['email']),
            trim((string)$data['phone']),
            (float)$data['commission_rate'],
            (int)$data['commission_fixed_amount'],
            $partnerId,
            $bossId,
        ]);
    }

    public function resetPromoCode(int $bossId, int $partnerId): string
    {
        $code = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', 'P'.bin2hex(random_bytes(4))), 0, 10));
        $qrCode = '/promo/'.$code;
        $stmt = $this->db->prepare("UPDATE users SET promo_code=?,qr_code=? WHERE id=? AND boss_id=? AND role='partenaire'");
        $stmt->execute([$code,$qrCode,$partnerId,$bossId]);
        return $code;
    }

    public function create(int $bossId, array $data): int
    {
        $dailyLimit=(int)$data['daily_limit'];
        $monthlyLimit=(int)$data['monthly_limit'];
        if ($dailyLimit<0 || $monthlyLimit<0) {
            throw new InvalidArgumentException('Les plafonds doivent être positifs ou nuls.');
        }
        $this->db->beginTransaction();
        try {
            (new Subscription($this->db))->assertPartnerCapacity($bossId);
            $account=new BossAccount($this->db);
            $account->ensure($bossId);
            $stmt=$this->db->prepare("SELECT balance FROM boss_accounts WHERE boss_id=? FOR UPDATE");
            $stmt->execute([$bossId]);
            $balance=$stmt->fetchColumn();
            if ($balance===false) {
                throw new DomainException('Compte Général du Boss introuvable.');
            }
            $stmt=$this->db->prepare("SELECT COALESCE(SUM(daily_limit),0) FROM partner_ceilings WHERE boss_id=?");
            $stmt->execute([$bossId]);
            $alreadyAllocated=(int)$stmt->fetchColumn();
            if ($alreadyAllocated+$dailyLimit>(int)$balance) {
                throw new DomainException('Création refusée : le plafond journalier demandé dépasse le solde disponible à allouer.');
            }
            $code = strtoupper(substr(preg_replace('/[^A-Z0-9]/', '', trim((string)($data['promo_code'] ?? ''))), 0, 30));
            if ($code === '') $code = strtoupper(substr(bin2hex(random_bytes(5)), 0, 10));
            $stmt = $this->db->prepare("INSERT INTO users
                (boss_id,name,email,phone,promo_code,qr_code,password,role,is_active,commission_rate,commission_fixed_amount)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'partenaire', 1, ?, ?)");
            $stmt->execute([
                $bossId,
                trim((string)$data['name']),
                trim((string)$data['email']),
                trim((string)$data['phone']),
                $code,
                '/promo/'.$code,
                password_hash((string)($data['password'] ?? 'Partenaire@2026'), PASSWORD_DEFAULT),
                (float)($data['commission_rate'] ?? 2),
                (int)($data['commission_fixed_amount'] ?? 0),
            ]);
            $partnerId = (int)$this->db->lastInsertId();
            $stmt = $this->db->prepare("INSERT INTO partner_ceilings (partner_id,boss_id,daily_limit,monthly_limit)
                                        VALUES (?, ?, ?, ?)");
            $stmt->execute([$partnerId,$bossId,$dailyLimit,$monthlyLimit]);
            $this->db->commit();
            return $partnerId;
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
