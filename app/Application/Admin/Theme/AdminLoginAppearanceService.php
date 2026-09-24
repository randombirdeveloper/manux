<?php

declare(strict_types=1);

namespace App\Application\Admin\Theme;

use App\Infrastructure\Services\AdminLoginPosterStorage;
use App\Settings\SettingsSchemaManager;

class AdminLoginAppearanceService
{
    private SettingsSchemaManager $settings;
    private AdminLoginPosterStorage $posterStorage;

    public function __construct(
        ?SettingsSchemaManager $settings = null,
        ?AdminLoginPosterStorage $posterStorage = null
    ) {
        $this->settings = $settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class)
            ? app(SettingsSchemaManager::class)
            : new SettingsSchemaManager());
        $this->posterStorage = $posterStorage ?? new AdminLoginPosterStorage();
    }

    public function getConfig(): AdminLoginAppearanceConfig
    {
        $raw = $this->settings->getSetting('admin_login_appearance', null);
        $seedPosters = $this->posterStorage->getSeedPosters();
        if (empty($seedPosters)) {
            $seedPosters = $this->posterStorage->seedDefaultPosters();
        }

        if ($raw === null || $raw === '') {
            return new AdminLoginAppearanceConfig(
                'dark',
                'crimson',
                AdminLoginAppearanceConfig::DEFAULT_CARD_WIDTH,
                'light_glass',
                'rounded',
                'moving_posters',
                AdminLoginAppearanceConfig::DEFAULT_OVERLAY_OPACITY,
                'slow',
                true,
                $seedPosters
            );
        }

        $decoded = is_string($raw) ? json_decode($raw, true) : (is_array($raw) ? $raw : []);
        if (!is_array($decoded)) {
            $decoded = [];
        }

        return AdminLoginAppearanceConfig::fromArray($decoded, $seedPosters);
    }

    public function updateConfig(array $data): AdminLoginAppearanceConfig
    {
        $current = $this->getConfig();
        $fallback = $current->activePosters;
        $config = AdminLoginAppearanceConfig::fromArray($data, $fallback);

        $validatedPosters = [];
        foreach ($config->activePosters as $posterUrl) {
            if ($this->posterStorage->validatePosterFileExists($posterUrl)) {
                $validatedPosters[] = $posterUrl;
            }
        }

        $cleanConfig = new AdminLoginAppearanceConfig(
            $config->themeMode,
            $config->themeAccent,
            $config->cardWidth,
            $config->cardSurface,
            $config->cardCorners,
            $config->backgroundType,
            $config->overlayOpacity,
            $config->animationSpeed,
            $config->sakuraEnabled,
            $validatedPosters
        );

        $this->settings->updateSetting('admin_login_appearance', json_encode($cleanConfig->toArray()));

        return $cleanConfig;
    }

    public function resetToDefaults(): AdminLoginAppearanceConfig
    {
        $seedPosters = $this->posterStorage->seedDefaultPosters();
        $defaultConfig = new AdminLoginAppearanceConfig(
            'dark',
            'crimson',
            AdminLoginAppearanceConfig::DEFAULT_CARD_WIDTH,
            'light_glass',
            'rounded',
            'moving_posters',
            AdminLoginAppearanceConfig::DEFAULT_OVERLAY_OPACITY,
            'slow',
            true,
            $seedPosters
        );

        $this->settings->updateSetting('admin_login_appearance', json_encode($defaultConfig->toArray()));

        return $defaultConfig;
    }

    public function getSeedPosters(): array
    {
        return $this->posterStorage->getSeedPosters();
    }

    public function seedDefaultPosters(): array
    {
        return $this->posterStorage->seedDefaultPosters();
    }

    public function getUserPosters(): array
    {
        return $this->posterStorage->getUserPosters();
    }

    public function saveUploadedPoster(mixed $file): string
    {
        return $this->posterStorage->saveUploadedPoster($file);
    }

    public function deleteUserPoster(string $url): bool
    {
        return $this->posterStorage->deleteUserPoster($url);
    }

    public function getPresentationData(?AdminLoginAppearanceConfig $config = null): array
    {
        $cfg = $config ?? $this->getConfig();
        $activePosters = [];

        foreach ($cfg->activePosters as $posterUrl) {
            if ($this->posterStorage->validatePosterFileExists($posterUrl)) {
                $activePosters[] = $posterUrl;
            }
        }

        $bgType = $cfg->backgroundType;
        if (($bgType === 'moving_posters' || $bgType === 'static_posters') && empty($activePosters)) {
            $bgType = 'stars';
        }

        $tracks = $this->buildTracks($activePosters);

        return [
            'config' => $cfg,
            'effective_bg_type' => $bgType,
            'poster_tracks' => [
                ['class' => 'scroll-left-1 admin-login-scroll-left-1', 'items' => $tracks['track1']],
                ['class' => 'scroll-right-1 admin-login-scroll-right-1', 'items' => $tracks['track2']],
                ['class' => 'scroll-left-2 admin-login-scroll-left-2', 'items' => $tracks['track3']],
                ['class' => 'scroll-right-2 admin-login-scroll-right-2', 'items' => $tracks['track4']],
            ],
            'active_posters' => $activePosters,
            'sakura_enabled' => $cfg->sakuraEnabled,
        ];
    }

    private function buildTracks(array $posters): array
    {
        $count = count($posters);
        if ($count === 0) {
            return [
                'track1' => [],
                'track2' => [],
                'track3' => [],
                'track4' => [],
            ];
        }

        if ($count === 1) {
            $t1 = $t2 = $t3 = $t4 = $posters;
        } else {
            $chunks = array_chunk($posters, max(1, (int)ceil($count / 4)));
            $t1 = $chunks[0] ?? $posters;
            $t2 = $chunks[1] ?? $chunks[0] ?? $posters;
            $t3 = $chunks[2] ?? $chunks[0] ?? $posters;
            $t4 = $chunks[3] ?? $chunks[1] ?? $chunks[0] ?? $posters;
        }

        $buildCycle = static function (array $items): array {
            if (empty($items)) {
                return [];
            }
            $group = $items;
            while (count($group) < 6) {
                $group = array_merge($group, $items);
            }
            if (count($group) > 12) {
                $group = array_slice($group, 0, 12);
            }
            return array_merge($group, $group);
        };

        return [
            'track1' => $buildCycle($t1),
            'track2' => $buildCycle($t2),
            'track3' => $buildCycle($t3),
            'track4' => $buildCycle($t4),
        ];
    }
}
