<?php

declare(strict_types=1);

namespace App\Domain\Entities;

class UserBan
{
    public const SCOPE_SITE = 'site';
    public const SCOPE_CATEGORY = 'category';

    public ?int $id = null;
    public string $tenant_id = 'default';
    public int $user_id = 0;
    public int $banned_by = 0;
    public string $scope = self::SCOPE_SITE;
    public ?int $category_id = null;
    public string $reason = '';
    public ?string $expires_at = null;
    public ?string $revoked_at = null;
    public ?int $revoked_by = null;
    public ?string $revocation_reason = null;
    public string $created_at = '';

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
    }

    public function isActive(): bool
    {
        if ($this->revoked_at !== null) {
            return false;
        }

        if ($this->expires_at === null) {
            return true;
        }

        return strtotime($this->expires_at) > time();
    }

    public function isSiteBan(): bool
    {
        return $this->scope === self::SCOPE_SITE;
    }

    public function isCategoryBan(?int $categoryId = null): bool
    {
        if ($this->scope !== self::SCOPE_CATEGORY) {
            return false;
        }

        if ($categoryId === null) {
            return true;
        }

        return $this->category_id === $categoryId;
    }
}
