<?php

declare(strict_types=1);

namespace App\Shared\Domain\Identity;

interface CurrentPrincipalInterface
{
    public function getUserId(): ?int;

    public function getTenantId(): ?int;

    public function isAuthenticated(): bool;

    public function hasRole(string $role): bool;
}
