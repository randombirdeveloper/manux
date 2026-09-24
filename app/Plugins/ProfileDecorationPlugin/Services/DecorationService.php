<?php

declare(strict_types=1);

namespace App\Plugins\ProfileDecorationPlugin\Services;

use App\Modules\Experience\Domain\Repository\ProfileDecorationRepositoryInterface;
use App\Plugins\ProfileDecorationPlugin\Entities\AvatarFrame;
use App\Plugins\ProfileDecorationPlugin\Entities\ThemePackage;
use App\Security\XssFilter;

final class DecorationService
{
    private ?ProfileDecorationRepositoryInterface $repository;
    private array $themes = [];
    private array $userEquippedThemes = [];

    public function __construct(
        ?ProfileDecorationRepositoryInterface $repository = null
    ) {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(ProfileDecorationRepositoryInterface::class)) {
            $this->repository = app(ProfileDecorationRepositoryInterface::class);
        } else {
            $this->repository = null;
        }
    }

    public function registerTheme(ThemePackage $theme): void
    {
        $this->themes[$theme->slug] = $theme;
    }

    public function getTheme(string $slug): ?ThemePackage
    {
        return $this->themes[$slug] ?? null;
    }

    public function getAvailableFrames(int $userReputation = 0, ?int $userRoleId = null): array
    {
        if ($this->repository === null) {
            return [];
        }

        $all = $this->repository->findActiveFrames();
        $available = [];

        foreach ($all as $frame) {
            if (!$frame instanceof AvatarFrame) {
                continue;
            }
            if ($userReputation < $frame->min_reputation) {
                continue;
            }
            if ($frame->role_id !== null && $frame->role_id > 0 && $userRoleId !== $frame->role_id) {
                continue;
            }
            $available[] = $frame;
        }

        return $available;
    }

    public function canEquipFrame(int $userId, int $frameId, array $userContext = []): bool
    {
        if ($this->repository === null) {
            return true;
        }

        $frame = $this->repository->findFrameById($frameId);
        if ($frame === null || !$frame->is_active) {
            return false;
        }

        if (isset($userContext['reputation'])) {
            $reputation = (int)$userContext['reputation'];
            if ($reputation < $frame->min_reputation) {
                return false;
            }
        }

        if (isset($userContext['role_id'])) {
            $roleId = (int)$userContext['role_id'];
            if ($frame->role_id !== null && $frame->role_id > 0 && $roleId !== $frame->role_id) {
                return false;
            }
        }

        return true;
    }

    public function equipFrame(int $userId, ?int $frameId, array $userContext = []): bool
    {
        if ($frameId !== null && !$this->canEquipFrame($userId, $frameId, $userContext)) {
            return false;
        }

        if ($this->repository !== null) {
            return $this->repository->equipFrame($userId, $frameId);
        }

        return true;
    }

    public function setBanner(int $userId, string $bannerUrl): bool
    {
        if ($this->repository !== null) {
            return $this->repository->setBanner($userId, $bannerUrl);
        }

        return true;
    }

    public function getFrame(int $id): ?AvatarFrame
    {
        return $this->repository !== null ? $this->repository->findFrameById($id) : null;
    }

    public function getAvailableThemes(array $userContext = []): array
    {
        $available = [];
        $reputation = (int)($userContext['reputation'] ?? 0);
        $userBadges = (array)($userContext['badges'] ?? []);
        $roleId = isset($userContext['role_id']) ? (int)$userContext['role_id'] : null;

        foreach ($this->themes as $theme) {
            if (!$theme->isActive) {
                continue;
            }

            if ($reputation < $theme->minReputation) {
                continue;
            }

            if ($theme->requiredBadgeId !== null && !in_array($theme->requiredBadgeId, $userBadges, true)) {
                continue;
            }

            if ($theme->requiredRoleId !== null && $roleId !== $theme->requiredRoleId) {
                continue;
            }

            $available[] = $theme;
        }

        return $available;
    }

    public function canEquipTheme(int $userId, string $themeSlug, array $userContext = []): bool
    {
        $theme = $this->getTheme($themeSlug);
        if ($theme === null || !$theme->isActive) {
            return false;
        }

        $reputation = (int)($userContext['reputation'] ?? 0);
        if ($reputation < $theme->minReputation) {
            return false;
        }

        $userBadges = (array)($userContext['badges'] ?? []);
        if ($theme->requiredBadgeId !== null && !in_array($theme->requiredBadgeId, $userBadges, true)) {
            return false;
        }

        $roleId = isset($userContext['role_id']) ? (int)$userContext['role_id'] : null;
        if ($theme->requiredRoleId !== null && $roleId !== $theme->requiredRoleId) {
            return false;
        }

        return true;
    }

    public function equipTheme(int $userId, string $themeSlug, array $userContext = []): bool
    {
        if (!$this->canEquipTheme($userId, $themeSlug, $userContext)) {
            return false;
        }

        $theme = $this->getTheme($themeSlug);
        if ($theme === null) {
            return false;
        }

        $this->userEquippedThemes[$userId] = $themeSlug;

        if ($theme->avatarFrameId !== null) {
            $this->equipFrame($userId, $theme->avatarFrameId, $userContext);
        }

        if ($theme->bannerUrl !== null) {
            $this->setBanner($userId, $theme->bannerUrl);
        }

        return true;
    }

    public function getUserTheme(int $userId): ?string
    {
        return $this->userEquippedThemes[$userId] ?? null;
    }

    public function renderThemeStyles(?string $themeSlug): string
    {
        if ($themeSlug === null || !isset($this->themes[$themeSlug])) {
            return '';
        }

        $theme = $this->themes[$themeSlug];
        $cssVars = [];

        if ($theme->primaryColor !== null) {
            $cssVars[] = '--theme-accent-primary: ' . XssFilter::escape($theme->primaryColor) . ';';
        }
        if ($theme->accentColor !== null) {
            $cssVars[] = '--theme-accent-secondary: ' . XssFilter::escape($theme->accentColor) . ';';
        }
        if ($theme->glowEffect !== null) {
            $cssVars[] = '--theme-accent-glow: ' . XssFilter::escape($theme->glowEffect) . ';';
        }

        if (empty($cssVars)) {
            return '';
        }

        return '<style class="user-theme-styles" data-theme="' . XssFilter::escape($themeSlug) . '">:root { ' . implode(' ', $cssVars) . ' }</style>';
    }
}
