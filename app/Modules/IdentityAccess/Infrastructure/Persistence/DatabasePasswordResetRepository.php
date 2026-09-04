<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\PasswordReset;
use App\Domain\Repositories\PasswordResetRepositoryInterface as LegacyPasswordResetRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\PasswordResetRepositoryInterface;

class DatabasePasswordResetRepository implements PasswordResetRepositoryInterface, LegacyPasswordResetRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function createToken(string $email, string $token, int $expiresInSeconds): void
    {
        $this->entityStore->deleteWhere(PasswordReset::class, ['email' => $email]);

        $reset = new PasswordReset();
        $reset->email = $email;
        $reset->token = $token;
        $reset->created_at = date('Y-m-d H:i:s');
        $this->entityStore->save($reset);
    }

    public function findByToken(string $token): ?array
    {
        $reset = $this->entityStore->findOneBy(PasswordReset::class, ['token' => $token]);
        return $reset instanceof PasswordReset ? (array)$reset : null;
    }

    public function deleteByEmail(string $email): void
    {
        $this->entityStore->deleteWhere(PasswordReset::class, ['email' => $email]);
    }
}
