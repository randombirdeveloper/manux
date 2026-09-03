<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface PasswordResetRepositoryInterface
{
    public function createToken(string $email, string $token, int $expiresInSeconds): void;

    public function findByToken(string $token): ?array;

    public function deleteByEmail(string $email): void;
}
