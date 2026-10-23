<?php

declare(strict_types=1);

namespace App\Enums;

enum ExternalListPlatform: string
{
    case AniList = 'anilist';
    case Kitsu = 'kitsu';
    case MyAnimeList = 'myanimelist';

    public static function tryFromInput(string $value): ?self
    {
        $normalized = strtolower(trim($value));
        return match ($normalized) {
            'anilist', 'al' => self::AniList,
            'kitsu' => self::Kitsu,
            'myanimelist', 'mal', 'my_anime_list' => self::MyAnimeList,
            default => null,
        };
    }

    public function label(): string
    {
        $key = 'theme.profile.platform_' . $this->value;
        $translated = function_exists('__') ? (string)__($key) : $key;
        if ($translated !== '' && $translated !== $key) {
            return $translated;
        }
        return match ($this) {
            self::AniList => (string)__('plugins.anilist.provider_name'),
            self::Kitsu => (string)__('plugins.kitsu.provider_name'),
            self::MyAnimeList => (string)__('plugins.mal.provider_name'),
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AniList => 'fa-solid fa-chart-simple',
            self::Kitsu => 'fa-solid fa-paw',
            self::MyAnimeList => 'fa-solid fa-film',
        };
    }

    public function profileUrl(string $username): string
    {
        return \App\Infrastructure\Services\ServiceEndpointResolver::getDefaultInstance()->resolve(
            $this->value . '.profile_url',
            null,
            ['username' => trim($username)]
        );
    }

    public function badgeClass(): string
    {
        return match ($this) {
            self::AniList => 'badge--info',
            self::Kitsu => 'badge--warning',
            self::MyAnimeList => 'badge--primary',
        };
    }
}
