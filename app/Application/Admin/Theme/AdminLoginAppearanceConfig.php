<?php

declare(strict_types=1);

namespace App\Application\Admin\Theme;

final class AdminLoginAppearanceConfig
{
    public const array ALLOWED_MODES = ['dark', 'light', 'midnight', 'ocean'];
    public const array ALLOWED_ACCENTS = ['crimson', 'emerald', 'indigo', 'amber', 'cyan'];
    public const array ALLOWED_SURFACES = ['opaque', 'light_glass'];
    public const array ALLOWED_CORNERS = ['soft', 'rounded'];
    public const array ALLOWED_BACKGROUNDS = ['auto', 'moving_posters', 'static_posters', 'stars', 'solid'];
    public const array ALLOWED_SPEEDS = ['slow', 'normal', 'fast'];
    public const int MIN_CARD_WIDTH = 400;
    public const int MAX_CARD_WIDTH = 520;
    public const int DEFAULT_CARD_WIDTH = 448;
    public const int MIN_OVERLAY_OPACITY = 40;
    public const int MAX_OVERLAY_OPACITY = 95;
    public const int DEFAULT_OVERLAY_OPACITY = 82;
    public const int MAX_ACTIVE_POSTERS = 24;

    public function __construct(
        public readonly string $themeMode = 'dark',
        public readonly string $themeAccent = 'crimson',
        public readonly int $cardWidth = self::DEFAULT_CARD_WIDTH,
        public readonly string $cardSurface = 'light_glass',
        public readonly string $cardCorners = 'rounded',
        public readonly string $backgroundType = 'moving_posters',
        public readonly int $overlayOpacity = self::DEFAULT_OVERLAY_OPACITY,
        public readonly string $animationSpeed = 'slow',
        public readonly bool $sakuraEnabled = true,
        public readonly array $activePosters = []
    ) {
    }

    public static function fromArray(array $data, array $fallbackPosters = []): self
    {
        $mode = (string)($data['theme_mode'] ?? 'dark');
        if (!in_array($mode, self::ALLOWED_MODES, true)) {
            $mode = 'dark';
        }

        $accent = (string)($data['theme_accent'] ?? 'crimson');
        if (!in_array($accent, self::ALLOWED_ACCENTS, true)) {
            $accent = 'crimson';
        }

        $width = (int)($data['card_width'] ?? self::DEFAULT_CARD_WIDTH);
        if ($width < self::MIN_CARD_WIDTH || $width > self::MAX_CARD_WIDTH) {
            $width = self::DEFAULT_CARD_WIDTH;
        }

        $surface = (string)($data['card_surface'] ?? 'light_glass');
        if (!in_array($surface, self::ALLOWED_SURFACES, true)) {
            $surface = 'light_glass';
        }

        $corners = (string)($data['card_corners'] ?? 'rounded');
        if (!in_array($corners, self::ALLOWED_CORNERS, true)) {
            $corners = 'rounded';
        }

        $bgType = (string)($data['background_type'] ?? 'moving_posters');
        if (!in_array($bgType, self::ALLOWED_BACKGROUNDS, true)) {
            $bgType = 'moving_posters';
        }

        $opacity = (int)($data['overlay_opacity'] ?? self::DEFAULT_OVERLAY_OPACITY);
        if ($opacity < self::MIN_OVERLAY_OPACITY || $opacity > self::MAX_OVERLAY_OPACITY) {
            $opacity = self::DEFAULT_OVERLAY_OPACITY;
        }

        $speed = (string)($data['animation_speed'] ?? 'slow');
        if (!in_array($speed, self::ALLOWED_SPEEDS, true)) {
            $speed = 'slow';
        }

        $sakura = isset($data['sakura_enabled']) ? (bool)$data['sakura_enabled'] : true;

        $posters = isset($data['active_posters']) && is_array($data['active_posters'])
            ? array_values(array_filter(array_map('strval', $data['active_posters']), fn (string $p): bool => $p !== ''))
            : $fallbackPosters;

        if (count($posters) > self::MAX_ACTIVE_POSTERS) {
            $posters = array_slice($posters, 0, self::MAX_ACTIVE_POSTERS);
        }

        return new self(
            $mode,
            $accent,
            $width,
            $surface,
            $corners,
            $bgType,
            $opacity,
            $speed,
            $sakura,
            $posters
        );
    }

    public function toArray(): array
    {
        return [
            'theme_mode' => $this->themeMode,
            'theme_accent' => $this->themeAccent,
            'card_width' => $this->cardWidth,
            'card_surface' => $this->cardSurface,
            'card_corners' => $this->cardCorners,
            'background_type' => $this->backgroundType,
            'overlay_opacity' => $this->overlayOpacity,
            'animation_speed' => $this->animationSpeed,
            'sakura_enabled' => $this->sakuraEnabled,
            'active_posters' => $this->activePosters,
        ];
    }
}
