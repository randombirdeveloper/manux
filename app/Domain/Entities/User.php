<?php

declare(strict_types=1);

namespace App\Domain\Entities;

use App\Domain\Enums\UserStatus;

class User
{
    public ?int $id = null;
    public string $username = '';
    public string $email = '';
    public string $password_hash = '';
    public int $role_id = Role::ROLE_MEMBER;
    public int $reputation = 0;
    public int $leaderboard_opt_out = 0;
    public int $status = 1;
    public bool $is_active = true;
    public bool $demo_user = false;
    public ?string $two_factor_secret = null;
    public string $created_at = '';
    public string $updated_at = '';
    public ?string $banner_url = null;
    public ?int $avatar_frame_id = null;
    public ?string $avatar = null;
    public ?string $role = null;
    public ?int $post_count = null;
    public ?string $custom_title = null;
    public ?string $signature = null;
    public ?string $deleted_at = null;
    public ?string $birthday = null;
    public string $cover_type = 'gradient';
    public string $cover_gradient = 'sunset_blaze';
    public ?string $cover_image = null;
    public ?string $email_verified_at = null;
    public int $email_verification_required = 0;
    public ?string $terms_agreed_version = null;
    public ?string $terms_agreed_at = null;
    public string|int|null $tenant_id = 'default';
    public int $version = 1;
    public ?string $secondary_role_ids = null;
    public ?int $permission_combination_id = null;

    public function __construct(array $attributes = [])
    {
        foreach ($attributes as $key => $val) {
            if ($key === 'status') {
                $this->status = UserStatus::fromValue($val)->value;
            } elseif (property_exists($this, $key)) {
                $this->{$key} = $val;
            }
        }
        if (empty($this->created_at)) {
            $this->created_at = date('Y-m-d H:i:s');
        }
        if (empty($this->updated_at)) {
            $this->updated_at = date('Y-m-d H:i:s');
        }
        if (!array_key_exists('status', $attributes)) {
            $this->status = UserStatus::ACTIVE->value;
        }
        $this->is_active = $this->getStatus()->canLogin();
    }

    public function getSecondaryRoleIds(): array
    {
        if ($this->secondary_role_ids === null || trim($this->secondary_role_ids) === '') {
            return [];
        }

        $raw = trim($this->secondary_role_ids);
        if (str_starts_with($raw, '[')) {
            $decoded = json_decode($raw, true);
            $parts = is_array($decoded) ? $decoded : [];
        } else {
            $parts = explode(',', $raw);
        }

        $ids = [];
        foreach ($parts as $p) {
            $id = (int)trim((string)$p);
            if ($id > 0 && $id !== $this->role_id) {
                $ids[$id] = $id;
            }
        }

        ksort($ids);
        return array_values($ids);
    }

    public function setSecondaryRoleIds(array $roleIds): void
    {
        $ids = [];
        foreach ($roleIds as $r) {
            $id = (int)$r;
            if ($id > 0 && $id !== $this->role_id) {
                $ids[$id] = $id;
            }
        }

        ksort($ids);
        $this->secondary_role_ids = empty($ids) ? null : implode(',', array_values($ids));
    }

    public function addSecondaryRoleId(int $roleId): bool
    {
        if ($roleId <= 0 || $roleId === $this->role_id) {
            return false;
        }

        $current = $this->getSecondaryRoleIds();
        if (in_array($roleId, $current, true)) {
            return false;
        }

        $current[] = $roleId;
        $this->setSecondaryRoleIds($current);
        return true;
    }

    public function removeSecondaryRoleId(int $roleId): bool
    {
        $current = $this->getSecondaryRoleIds();
        if (!in_array($roleId, $current, true)) {
            return false;
        }

        $filtered = array_values(array_filter($current, static fn (int $id): bool => $id !== $roleId));
        $this->setSecondaryRoleIds($filtered);
        return true;
    }

    public function getEffectiveRoleIds(): array
    {
        $ids = $this->getSecondaryRoleIds();
        if ($this->role_id > 0 && !in_array($this->role_id, $ids, true)) {
            $ids[] = $this->role_id;
        }
        sort($ids);
        return $ids;
    }

    public function isEmailVerified(): bool
    {
        return $this->email_verified_at !== null && $this->email_verified_at !== '';
    }

    public function requiresEmailVerification(): bool
    {
        return $this->email_verification_required === 1 && !$this->isEmailVerified();
    }

    public function getStatus(): UserStatus
    {
        return UserStatus::fromValue($this->status);
    }

    public function setStatus(int|UserStatus $status): void
    {
        $enum = UserStatus::fromValue($status);
        $this->status = $enum->value;
        $this->is_active = $enum->canLogin();
    }

    public function isActive(): bool
    {
        return $this->getStatus() === UserStatus::ACTIVE;
    }

    public function isPending(): bool
    {
        return $this->getStatus() === UserStatus::PENDING;
    }

    public function isSuspended(): bool
    {
        return $this->getStatus() === UserStatus::SUSPENDED;
    }

    public function isBanned(): bool
    {
        return $this->getStatus() === UserStatus::BANNED;
    }
}
