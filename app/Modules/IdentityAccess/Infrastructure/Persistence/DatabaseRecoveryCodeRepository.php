<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\TwoFactorRecoveryCode;
use App\Domain\Repositories\RecoveryCodeRepositoryInterface as LegacyRecoveryCodeRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RecoveryCodeRepositoryInterface;

class DatabaseRecoveryCodeRepository implements RecoveryCodeRepositoryInterface, LegacyRecoveryCodeRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function storeCodes(int $userId, array $hashedCodes): void
    {
        $this->deleteAllForUser($userId);

        $now = date('Y-m-d H:i:s');
        foreach ($hashedCodes as $hash) {
            $code = new TwoFactorRecoveryCode();
            $code->user_id = $userId;
            $code->code_hash = (string)$hash;
            $code->used_at = null;
            $code->created_at = $now;
            $this->entityStore->persist($code);
        }
        $this->entityStore->flush();
    }

    public function findUnusedCodes(int $userId): array
    {
        $records = $this->entityStore->findBy(TwoFactorRecoveryCode::class, ['user_id' => $userId, 'used_at' => null]);
        return array_map(static fn (TwoFactorRecoveryCode $c): string => $c->code_hash, $records);
    }

    public function markAsUsed(int $userId, string $codeHash): bool
    {
        $affected = $this->entityStore->updateWhere(
            TwoFactorRecoveryCode::class,
            ['used_at' => date('Y-m-d H:i:s')],
            ['user_id' => $userId, 'code_hash' => $codeHash, 'used_at' => null]
        );
        return $affected > 0;
    }

    public function deleteAllForUser(int $userId): void
    {
        $this->entityStore->deleteWhere(TwoFactorRecoveryCode::class, ['user_id' => $userId]);
    }
}
