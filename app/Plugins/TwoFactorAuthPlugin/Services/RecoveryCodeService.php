<?php

declare(strict_types=1);

namespace App\Plugins\TwoFactorAuthPlugin\Services;

use App\Modules\IdentityAccess\Domain\Repository\RecoveryCodeRepositoryInterface;

final class RecoveryCodeService
{
    public function __construct(private RecoveryCodeRepositoryInterface $repository)
    {
    }

    public function generateCodes(int $userId, int $count = 8): array
    {
        $plainCodes = [];
        $hashes = [];
        for ($i = 0; $i < $count; $i++) {
            $code = strtoupper(substr(bin2hex(random_bytes(6)), 0, 10));
            $plainCodes[] = $code;
            $hashes[] = password_hash($code, PASSWORD_DEFAULT);
        }
        $this->repository->storeCodes($userId, $hashes);
        return $plainCodes;
    }

    public function verifyAndConsumeCode(int $userId, string $code): bool
    {
        $cleanCode = strtoupper(trim($code));
        if ($cleanCode === '') {
            return false;
        }

        $hashes = $this->repository->findUnusedCodes($userId);
        foreach ($hashes as $hash) {
            if (password_verify($cleanCode, (string)$hash)) {
                $this->repository->markAsUsed($userId, (string)$hash);
                return true;
            }
        }

        return false;
    }

    public function getRemainingCount(int $userId): int
    {
        return count($this->repository->findUnusedCodes($userId));
    }
}
