<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Entities;

final class ThemePackage
{
    public function __construct(
        public readonly string $slug,
        public readonly string $name,
        public readonly ?int $avatarFrameId = null,
        public readonly ?string $bannerUrl = null,
        public readonly ?string $primaryColor = null,
        public readonly ?string $accentColor = null,
        public readonly ?string $glowEffect = null,
        public readonly int $minReputation = 0,
        public readonly ?int $requiredBadgeId = null,
        public readonly ?int $requiredRoleId = null,
        public readonly bool $isActive = true
    ) {
    }

    public static function fromArray(array $data): self
    {
        return new self(
            slug: (string)($data['slug'] ?? 'default'),
            name: (string)($data['name'] ?? 'Custom Theme'),
            avatarFrameId: isset($data['avatar_frame_id']) ? (int)$data['avatar_frame_id'] : null,
            bannerUrl: isset($data['banner_url']) ? (string)$data['banner_url'] : null,
            primaryColor: isset($data['primary_color']) ? (string)$data['primary_color'] : null,
            accentColor: isset($data['accent_color']) ? (string)$data['accent_color'] : null,
            glowEffect: isset($data['glow_effect']) ? (string)$data['glow_effect'] : null,
            minReputation: (int)($data['min_reputation'] ?? 0),
            requiredBadgeId: isset($data['required_badge_id']) ? (int)$data['required_badge_id'] : null,
            requiredRoleId: isset($data['required_role_id']) ? (int)$data['required_role_id'] : null,
            isActive: (bool)($data['is_active'] ?? true)
        );
    }

    public function toArray(): array
    {
        return [
            'slug' => $this->slug,
            'name' => $this->name,
            'avatar_frame_id' => $this->avatarFrameId,
            'banner_url' => $this->bannerUrl,
            'primary_color' => $this->primaryColor,
            'accent_color' => $this->accentColor,
            'glow_effect' => $this->glowEffect,
            'min_reputation' => $this->minReputation,
            'required_badge_id' => $this->requiredBadgeId,
            'required_role_id' => $this->requiredRoleId,
            'is_active' => $this->isActive,
        ];
    }
}
