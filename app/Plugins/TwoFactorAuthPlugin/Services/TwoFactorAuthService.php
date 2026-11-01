<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Services;

use App\Auth\DefaultTotpGateway;
use App\Contracts\Auth\TwoFactorTotpGateway;
use App\Domain\Entities\UserTwoFactorAuth;
use App\Modules\IdentityAccess\Domain\Repository\TwoFactorAuthRepositoryInterface;

class TwoFactorAuthService implements TwoFactorTotpGateway
{
    private TwoFactorTotpGateway $totpGateway;

    public function __construct(
        private ?TwoFactorAuthRepositoryInterface $repository = null,
        ?TwoFactorTotpGateway $totpGateway = null
    ) {
        if ($this->repository === null && function_exists('app') && app()->has(TwoFactorAuthRepositoryInterface::class)) {
            $this->repository = app(TwoFactorAuthRepositoryInterface::class);
        }
        $this->totpGateway = $totpGateway ?? new DefaultTotpGateway();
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
        return $this->totpGateway->generateSecret($length);
    }

    public function generateRecoveryCodes(int $count = 8): array
    {
        return $this->totpGateway->generateRecoveryCodes($count);
    }

    public function verifyCode(string $secret, string $code, int $discrepancy = 1): bool
    {
        return $this->totpGateway->verifyCode($secret, $code, $discrepancy);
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
}
