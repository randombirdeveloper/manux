<?php

declare(strict_types=1);

namespace App\Auth;

class TwoFactorManager implements TwoFactorAuthInterface
{
    public function generateSecret(int $length = 16): string
    {
        $b32 = '234567QWERTYUIOPASDFGHJKLZXCVBNM';
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $b32[random_int(0, strlen($b32) - 1)];
        }
        return $secret;
    }

    public function getQrCodeUrl(string $username, string $secret, string $issuer = 'EnterpriseForum'): string
    {
        $label = rawurlencode("{$issuer}:{$username}");
        $issuerEncoded = rawurlencode($issuer);
        return "otpauth://totp/{$label}?secret={$secret}&issuer={$issuerEncoded}";
    }

    public function verifyCode(string $secret, string $code, int $discrepancy = 1): bool
    {
        $currentTimeSlice = (int)floor(time() / 30);

        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $calculatedCode = $this->calculateTotp($secret, $currentTimeSlice + $i);
            if (hash_equals($calculatedCode, $code)) {
                return true;
            }
        }

        return false;
    }

    public function generateRecoveryCodes(int $count = 8): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = bin2hex(random_bytes(5));
        }
        return $codes;
    }

    private function calculateTotp(string $secret, int $timeSlice): string
    {
        $secretKey = $this->base32Decode($secret);
        $time = pack('N*', 0) . pack('N*', $timeSlice);

        $hmac = hash_hmac('sha1', $time, $secretKey, true);
        $offset = ord(substr($hmac, -1)) & 0x0F;
        $hashpart = substr($hmac, $offset, 4);

        $unpacked = unpack('N', $hashpart);
        $value = is_array($unpacked) ? (int)$unpacked[1] : 0;
        $value = $value & 0x7FFFFFFF;

        $modulo = 10 ** 6;
        return str_pad((string)($value % $modulo), 6, '0', STR_PAD_LEFT);
    }

    private function base32Decode(string $b32): string
    {
        $b32 = strtoupper($b32);
        $b32chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
        $b32charsFlipped = array_flip(str_split($b32chars));

        $binaryString = '';
        for ($i = 0; $i < strlen($b32); $i++) {
            if (!isset($b32charsFlipped[$b32[$i]])) {
                continue;
            }
            $binaryString .= str_pad(decbin($b32charsFlipped[$b32[$i]]), 5, '0', STR_PAD_LEFT);
        }

        $eightBitChunks = str_split($binaryString, 8);
        $binary = '';

        foreach ($eightBitChunks as $chunk) {
            if (strlen($chunk) === 8) {
                $binary .= chr((int)bindec($chunk));
            }
        }

        return $binary;
    }
}

