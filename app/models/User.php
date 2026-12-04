<?php
require_once __DIR__ . '/../core/Database.php';

class User
{
    private PDO $db;

    public function __construct(?PDO $db = null)
    {
        $this->db = $db ?? Database::getInstance()->getConnection();
    }

    public function find(int $userId): ?array
    {
        $stmt = $this->db->prepare("SELECT * FROM users WHERE id=?");
        $stmt->execute([$userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function updateProfile(int $userId, array $data): bool
    {
        $name = trim((string)$data['name']);
        $email = trim((string)$data['email']);
        $phone = trim((string)$data['phone']);
        if (!empty($data['password'])) {
            $stmt = $this->db->prepare("UPDATE users SET name=?,email=?,phone=?,password=? WHERE id=?");
            return $stmt->execute([$name,$email,$phone,password_hash((string)$data['password'], PASSWORD_DEFAULT),$userId]);
        }
        $stmt = $this->db->prepare("UPDATE users SET name=?,email=?,phone=? WHERE id=?");
        return $stmt->execute([$name,$email,$phone,$userId]);
    }
}
