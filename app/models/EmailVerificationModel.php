<?php

class EmailVerificationModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(int $userId, string $token): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO email_verifications (user_id, token, created_at) VALUES (:user_id, :token, NOW())'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':token' => $token,
        ]);
    }

    public function deleteAllForUser(int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM email_verifications WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
    }

    public function findByToken(string $token): ?array
    {
        $stmt = $this->db->prepare('SELECT id, user_id, token, created_at FROM email_verifications WHERE token = :token LIMIT 1');
        $stmt->execute([':token' => $token]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function deleteById(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM email_verifications WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }
}

