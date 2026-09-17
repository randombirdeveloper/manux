<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Services;

use App\Contracts\Auth\TwoFactorTotpGateway;
use App\Domain\Entities\UserTwoFactorAuth;
use App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface;

class TwoFactorAuthService implements TwoFactorTotpGateway
{
    public function __construct(private ?TwoFactorAuthRepositoryInterface $repository = null)
    {
        if ($this->repository === null && function_exists('app') && app()->has(TwoFactorAuthRepositoryInterface::class)) {
            $this->repository = app(TwoFactorAuthRepositoryInterface::class);
        }
    }

    public function getTwoFactorForUser(int $userId): ?array
    {
        if ($this->repository === null) {
            return null;
        }

        $twoFactor = $this->repository->findByUserId($userId);
        if ($twoFactor === null) {
            return null;
        }

        $recoveryCodes = [];
        if (!empty($twoFactor->recovery_codes)) {
            $decoded = json_decode((string)$twoFactor->recovery_codes, true);
            if (is_array($decoded)) {
                $recoveryCodes = $decoded;
            }
        }

        return [
            'id' => (int)($twoFactor->id ?? 0),
            'user_id' => $twoFactor->user_id,
            'secret' => $twoFactor->secret,
            'recovery_codes' => $recoveryCodes,
            'is_enabled' => $twoFactor->is_enabled,
            'confirmed_at' => $twoFactor->confirmed_at ?? null,
            'created_at' => $twoFactor->created_at,
            'updated_at' => $twoFactor->updated_at,
        ];
    }

    public function isEnabled(int $userId): bool
    {
        $record = $this->getTwoFactorForUser($userId);
        return $record !== null && $record['is_enabled'] === true;
    }

    public function enableTwoFactor(int $userId, string $secret, array $recoveryCodes): void
    {
        if ($this->repository === null) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $twoFactor = $this->repository->findByUserId($userId);
        if ($twoFactor === null) {
            $twoFactor = new UserTwoFactorAuth();
            $twoFactor->user_id = $userId;
            $twoFactor->created_at = $now;
        }

        $twoFactor->secret = $secret;
        $twoFactor->recovery_codes = (string)json_encode($recoveryCodes, JSON_UNESCAPED_UNICODE);
        $twoFactor->is_enabled = true;
        $twoFactor->confirmed_at = $now;
        $twoFactor->updated_at = $now;

        $this->repository->save($twoFactor);
    }

    public function disableTwoFactor(int $userId): void
    {
        if ($this->repository === null) {
            return;
        }

        $twoFactor = $this->repository->findByUserId($userId);
        if ($twoFactor !== null) {
            $twoFactor->is_enabled = false;
            $twoFactor->confirmed_at = null;
            $twoFactor->updated_at = date('Y-m-d H:i:s');
            $this->repository->save($twoFactor);
        }
    }

    public function deleteTwoFactor(int $userId): void
    {
        $this->repository?->deleteByUserId($userId);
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

        $twoFactor = $this->repository?->findByUserId($userId);
        if ($twoFactor !== null) {
            $twoFactor->recovery_codes = (string)json_encode($codes, JSON_UNESCAPED_UNICODE);
            $twoFactor->updated_at = date('Y-m-d H:i:s');
            $this->repository?->save($twoFactor);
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
