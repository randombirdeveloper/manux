<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Services;

use App\Database\Connection;
use PDO;

final class RecoveryCodeService
{
    public function __construct(private Connection $connection)
    {
    }

    public function generateCodes(int $userId, int $count = 8): array
    {
        $pdo = $this->connection->getPdo();
        $deleteStmt = $pdo->prepare('DELETE FROM two_factor_recovery_codes WHERE user_id = :user_id');
        $deleteStmt->execute([':user_id' => $userId]);

        $plainCodes = [];
        $insertStmt = $pdo->prepare('INSERT INTO two_factor_recovery_codes (user_id, code_hash, created_at) VALUES (:user_id, :code_hash, :created_at)');
        $now = date('Y-m-d H:i:s');

        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
            $plainCodes[] = $code;
            $hash = password_hash($code, PASSWORD_DEFAULT);
            $insertStmt->execute([
                ':user_id' => $userId,
                ':code_hash' => $hash,
                ':created_at' => $now,
            ]);
        }

        return $plainCodes;
    }

    public function verifyAndConsumeCode(int $userId, string $code): bool
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return false;
        }

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT id, code_hash FROM two_factor_recovery_codes WHERE user_id = :user_id AND used_at IS NULL');
        $stmt->execute([':user_id' => $userId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        foreach ($rows as $row) {
            if (password_verify($cleanCode, (string)$row['code_hash'])) {
                $updateStmt = $pdo->prepare('UPDATE two_factor_recovery_codes SET used_at = :used_at WHERE id = :id');
                $updateStmt->execute([
                    ':used_at' => date('Y-m-d H:i:s'),
                    ':id' => (int)$row['id'],
                ]);
                return true;
            }
        }

        return false;
    }

    public function getRemainingCount(int $userId): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM two_factor_recovery_codes WHERE user_id = :user_id AND used_at IS NULL');
        $stmt->execute([':user_id' => $userId]);
        return (int)$stmt->fetchColumn();
    }
}
