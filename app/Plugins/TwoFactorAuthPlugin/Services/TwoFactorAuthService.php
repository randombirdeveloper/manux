<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Services;

use App\Database\Connection;
use PDO;

class TwoFactorAuthService
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function getTwoFactorForUser(int $userId): ?array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("SELECT * FROM user_two_factor_auth WHERE user_id = :user_id LIMIT 1");
        if ($stmt === false) {
            return null;
        }

        $stmt->execute(['user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row)) {
            return null;
        }

        $recoveryCodes = [];
        if (!empty($row['recovery_codes'])) {
            $decoded = json_decode((string)$row['recovery_codes'], true);
            if (is_array($decoded)) {
                $recoveryCodes = $decoded;
            }
        }

        return [
            'id' => (int)($row['id'] ?? 0),
            'user_id' => (int)($row['user_id'] ?? 0),
            'secret' => (string)($row['secret'] ?? ''),
            'recovery_codes' => $recoveryCodes,
            'is_enabled' => (bool)($row['is_enabled'] ?? false),
            'confirmed_at' => $row['confirmed_at'] ?? null,
            'created_at' => $row['created_at'] ?? null,
            'updated_at' => $row['updated_at'] ?? null,
        ];
    }

    public function isEnabled(int $userId): bool
    {
        $record = $this->getTwoFactorForUser($userId);
        return $record !== null && $record['is_enabled'] === true;
    }

    public function enableTwoFactor(int $userId, string $secret, array $recoveryCodes): void
    {
        $pdo = $this->connection->getPdo();
        $existing = $this->getTwoFactorForUser($userId);
        $now = date('Y-m-d H:i:s');
        $jsonCodes = (string)json_encode($recoveryCodes, JSON_UNESCAPED_UNICODE);

        if ($existing !== null) {
            $stmt = $pdo->prepare("UPDATE user_two_factor_auth SET secret = :secret, recovery_codes = :recovery_codes, is_enabled = :is_enabled, confirmed_at = :confirmed_at, updated_at = :updated_at WHERE user_id = :user_id");
            if ($stmt !== false) {
                $stmt->execute([
                    'secret' => $secret,
                    'recovery_codes' => $jsonCodes,
                    'is_enabled' => 1,
                    'confirmed_at' => $now,
                    'updated_at' => $now,
                    'user_id' => $userId,
                ]);
            }
        } else {
            $stmt = $pdo->prepare("INSERT INTO user_two_factor_auth (user_id, secret, recovery_codes, is_enabled, confirmed_at, created_at, updated_at) VALUES (:user_id, :secret, :recovery_codes, :is_enabled, :confirmed_at, :created_at, :updated_at)");
            if ($stmt !== false) {
                $stmt->execute([
                    'user_id' => $userId,
                    'secret' => $secret,
                    'recovery_codes' => $jsonCodes,
                    'is_enabled' => 1,
                    'confirmed_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function disableTwoFactor(int $userId): void
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("UPDATE user_two_factor_auth SET is_enabled = :is_enabled, confirmed_at = NULL, updated_at = :updated_at WHERE user_id = :user_id");
        if ($stmt !== false) {
            $stmt->execute([
                'is_enabled' => 0,
                'updated_at' => date('Y-m-d H:i:s'),
                'user_id' => $userId,
            ]);
        }
    }

    public function deleteTwoFactor(int $userId): void
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("DELETE FROM user_two_factor_auth WHERE user_id = :user_id");
        if ($stmt !== false) {
            $stmt->execute(['user_id' => $userId]);
        }
    }

    public function generateSecret(int $length = 16): string
    {
        $chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $secret = '';
        $max = strlen($chars) - 1;
        for ($i = 0; $i < $length; $i++) {
            $secret .= $chars[random_int(0, $max)];
        }
        return $secret;
    }

    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtoupper(bin2hex(random_bytes(4)));
        }
        return $codes;
    }

    public function verifyCode(string $secret, string $code, int $discrepancy = 1): bool
    {
        $cleanCode = trim($code);
        if (strlen($cleanCode) !== 6 || !ctype_digit($cleanCode)) {
            return false;
        }

        $timeSlice = (int)floor(time() / 30);

        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $calculated = $this->calculateTotp($secret, $timeSlice + $i);
            if (hash_equals($calculated, $cleanCode)) {
                return true;
            }
        }

        return false;
    }

    public function verifyAndConsumeRecoveryCode(int $userId, string $code): bool
    {
        $record = $this->getTwoFactorForUser($userId);
        if ($record === null || !$record['is_enabled']) {
            return false;
        }

        $cleanCode = strtoupper(trim($code));
        $codes = $record['recovery_codes'];

        $key = array_search($cleanCode, $codes, true);
        if ($key === false) {
            return false;
        }

        unset($codes[$key]);
        $codes = array_values($codes);

        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare("UPDATE user_two_factor_auth SET recovery_codes = :recovery_codes, updated_at = :updated_at WHERE user_id = :user_id");
        if ($stmt !== false) {
            $stmt->execute([
                'recovery_codes' => (string)json_encode($codes, JSON_UNESCAPED_UNICODE),
                'updated_at' => date('Y-m-d H:i:s'),
                'user_id' => $userId,
            ]);
        }

        return true;
    }

    private function calculateTotp(string $secret, int $timeSlice): string
    {
        $secretKey = $this->base32Decode($secret);
        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, $secretKey, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $hashPart = substr($hash, $offset, 4);
        $value = unpack('N', $hashPart);
        $rawNum = is_array($value) && isset($value[1]) ? (int)$value[1] : 0;
        $valueNum = $rawNum & 0x7FFFFFFF;
        $modulo = $valueNum % 1000000;
        return str_pad((string)$modulo, 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $b32): string
    {
        $lookup = [
            'A' => 0, 'B' => 1, 'C' => 2, 'D' => 3, 'E' => 4, 'F' => 5, 'G' => 6, 'H' => 7,
            'I' => 8, 'J' => 9, 'K' => 10, 'L' => 11, 'M' => 12, 'N' => 13, 'O' => 14, 'P' => 15,
            'Q' => 16, 'R' => 17, 'S' => 18, 'T' => 19, 'U' => 20, 'V' => 21, 'W' => 22, 'X' => 23,
            'Y' => 24, 'Z' => 25, '2' => 26, '3' => 27, '4' => 28, '5' => 29, '6' => 30, '7' => 31,
        ];

        $b32 = strtoupper($b32);
        $buffer = 0;
        $bufferSize = 0;
        $output = '';

        for ($i = 0; $i < strlen($b32); $i++) {
            $char = $b32[$i];
            if (!isset($lookup[$char])) {
                continue;
            }
            $buffer = ($buffer << 5) | $lookup[$char];
            $bufferSize += 5;

            if ($bufferSize >= 8) {
                $bufferSize -= 8;
                $output .= chr(($buffer >> $bufferSize) & 0xFF);
            }
        }

        return $output;
    }
}
