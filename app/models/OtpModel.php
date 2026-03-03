<?php

class OtpModel
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::getConnection();
    }

    public function create(int $userId, string $otpHash, string $expiresAt): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO otp_codes (user_id, otp_code, expires_at) VALUES (:user_id, :otp_code, :expires_at)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':otp_code' => $otpHash,
            ':expires_at' => $expiresAt,
        ]);
    }

    public function getLatestForUser(int $userId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, user_id, otp_code, expires_at FROM otp_codes WHERE user_id = :user_id ORDER BY id DESC LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function deleteAllForUser(int $userId): void
    {
        $stmt = $this->db->prepare('DELETE FROM otp_codes WHERE user_id = :user_id');
        $stmt->execute([':user_id' => $userId]);
    }
}

