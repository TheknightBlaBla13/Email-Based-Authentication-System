<?php

class UserModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare('SELECT id, fullname, email, password, is_verified FROM users WHERE email = :email LIMIT 1');
        $stmt->execute([':email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT id, fullname, email, is_verified FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(string $fullname, string $email, string $passwordHash): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO users (fullname, email, password, is_verified, created_at) VALUES (:fullname, :email, :password, 0, NOW())'
        );
        $stmt->execute([
            ':fullname' => $fullname,
            ':email' => $email,
            ':password' => $passwordHash,
        ]);

        return (int)$this->db->lastInsertId();
    }

    public function markVerified(int $userId): bool
    {
        $stmt = $this->db->prepare('UPDATE users SET is_verified = 1 WHERE id = :id');
        return $stmt->execute([':id' => $userId]);
    }
}

