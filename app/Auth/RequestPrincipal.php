<?php

declare(strict_types=1);

namespace App\Auth;

use App\Domain\Entities\Tenant;
use App\Domain\Entities\TenantMembership;
use App\Domain\Entities\User;
use App\Tenancy\TenantIdentity;

final class RequestPrincipal
{
    public function __construct(
        private readonly int $userId,
        private readonly string $authMethod,
        private readonly TenantIdentity $tenant,
        private readonly ?int $roleId = null,
        private readonly bool $isRoot = false,
        private readonly bool $isGuest = false,
        private readonly array $tokenScopes = [],
        private readonly ?int $tokenId = null,
        private readonly ?User $user = null,
        private readonly ?TenantMembership $membership = null
    ) {
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getAuthMethod(): string
    {
        return $this->authMethod;
    }

    public function getTenant(): TenantIdentity
    {
        return $this->tenant;
    }

    public function getTenantId(): string
    {
        return $this->tenant->getSlug();
    }

    public function getTenantDatabaseId(): int
    {
        return $this->tenant->getId();
    }

    public function getRoleId(): ?int
    {
        return $this->roleId;
    }

    public function isRoot(): bool
    {
        return $this->isRoot;
    }

    public function isGuest(): bool
    {
        return $this->isGuest;
    }

    public function isAuthenticated(): bool
    {
        return $this->userId > 0 && !$this->isGuest;
    }

    public function getTokenScopes(): array
    {
        return $this->tokenScopes;
    }

    public function getTokenId(): ?int
    {
        return $this->tokenId;
    }

    public function getUser(): ?User
    {
        return $this->user;
    }

    public function getMembership(): ?TenantMembership
    {
        return $this->membership;
    }

    public function allowsScope(string $permission): bool
    {
        if ($this->authMethod !== 'pat' || $this->tokenId === null || $this->tokenId === 0) {
            return true;
        }

        if (empty($this->tokenScopes)) {
            return false;
        }

        foreach ($this->tokenScopes as $scope) {
            $normalized = trim((string)$scope);
            if ($normalized === '*' || $normalized === $permission) {
                return true;
            }

            if (str_ends_with($normalized, '.*') && str_starts_with($permission, substr($normalized, 0, -1))) {
                return true;
            }
        }

        return false;
    }

    public static function guest(?TenantIdentity $tenant = null): self
    {
        return new self(
            userId: 0,
            authMethod: 'guest',
            tenant: $tenant ?? TenantIdentity::default(),
            roleId: null,
            isRoot: false,
            isGuest: true,
            tokenScopes: [],
            tokenId: null,
            user: null,
            membership: null
        );
    }

    public static function authenticated(
        int $userId,
        string $authMethod,
        TenantIdentity $tenant,
        ?int $roleId = null,
        bool $isRoot = false,
        array $tokenScopes = [],
        ?int $tokenId = null,
        ?User $user = null,
        ?TenantMembership $membership = null
    ): self {
        return new self(
            userId: $userId,
            authMethod: $authMethod,
            tenant: $tenant,
            roleId: $roleId,
            isRoot: $isRoot,
            isGuest: false,
            tokenScopes: $tokenScopes,
            tokenId: $tokenId,
            user: $user,
            membership: $membership
        );
    }
}
