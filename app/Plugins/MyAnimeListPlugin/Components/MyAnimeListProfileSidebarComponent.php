<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin\Components;

use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;
use App\View\Components\AbstractComponent;

class MyAnimeListProfileSidebarComponent extends AbstractComponent
{
    private MalApiClient $client;

    public function __construct(?MalApiClient $client = null)
    {
        $this->client = $client ?? new MalApiClient();
    }

    public function getName(): string
    {
        return 'mal_profile_sidebar';
    }

    public function getCategory(): string
    {
        return 'profile';
    }

    public function getIcon(): string
    {
        return 'fa-film';
    }

    public function getDefaultProps(): array
    {
        return ['user_id' => 0];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        if (!\App\Plugins\MyAnimeListPlugin\MyAnimeListPlugin::isAttached()) {
            return '';
        }

        $userId = (int)($props['user_id'] ?? 0);
        if ($userId <= 0) {
            return '';
        }

        $profile = $this->client->getProfile($userId);
        if (!$profile instanceof MalProfile || $profile->mal_username === '') {
            return '';
        }

        $malUsername = htmlspecialchars($profile->mal_username, ENT_QUOTES, 'UTF-8');
        $animeCount = (int)$profile->anime_count;
        $mangaCount = (int)$profile->manga_count;
        $meanScore = number_format($profile->mean_score, 1);
        $daysWatched = number_format($profile->days_watched, 1);

        $title = htmlspecialchars(__('plugins.mal.profile_widget_title'), ENT_QUOTES, 'UTF-8');
        $animeLabel = htmlspecialchars(__('plugins.mal.anime'), ENT_QUOTES, 'UTF-8');
        $mangaLabel = htmlspecialchars(__('plugins.mal.manga'), ENT_QUOTES, 'UTF-8');
        $scoreLabel = htmlspecialchars(__('plugins.mal.mean_score'), ENT_QUOTES, 'UTF-8');
        $daysLabel = htmlspecialchars(__('plugins.mal.days_watched'), ENT_QUOTES, 'UTF-8');
        $viewMalLabel = htmlspecialchars(__('plugins.mal.view_on_mal'), ENT_QUOTES, 'UTF-8');

        return "<div class='mal-profile-widget bg-dark-surface border border-dark-border rounded-2xl p-4 shadow-lg space-y-3' data-mal-user='{$malUsername}'>
            <div class='flex items-center justify-between border-b border-dark-border/60 pb-2.5'>
                <div class='flex items-center gap-2 font-bold text-xs text-white'>
                    <i class='fa-solid fa-play text-blue-400'></i>
                    <span>{$title}</span>
                </div>
                <a href='https://myanimelist.net/profile/{$malUsername}' target='_blank' rel='noopener noreferrer' class='text-[11px] text-blue-400 hover:text-blue-300 font-mono no-underline'>@{$malUsername}</a>
            </div>
            <div class='grid grid-cols-2 gap-2 text-center text-xs'>
                <div class='bg-dark-bg/60 p-2 rounded-xl border border-dark-border/40'>
                    <span class='block font-black text-brand-400 text-sm'>{$animeCount}</span>
                    <span class='text-[10px] text-dark-muted font-medium'>{$animeLabel}</span>
                </div>
                <div class='bg-dark-bg/60 p-2 rounded-xl border border-dark-border/40'>
                    <span class='block font-black text-purple-400 text-sm'>{$mangaCount}</span>
                    <span class='text-[10px] text-dark-muted font-medium'>{$mangaLabel}</span>
                </div>
                <div class='bg-dark-bg/60 p-2 rounded-xl border border-dark-border/40'>
                    <span class='block font-black text-amber-400 text-sm'><i class='fa-solid fa-star text-xs mr-1'></i>{$meanScore}</span>
                    <span class='text-[10px] text-dark-muted font-medium'>{$scoreLabel}</span>
                </div>
                <div class='bg-dark-bg/60 p-2 rounded-xl border border-dark-border/40'>
                    <span class='block font-black text-emerald-400 text-sm'>{$daysWatched}</span>
                    <span class='text-[10px] text-dark-muted font-medium'>{$daysLabel}</span>
                </div>
            </div>
            <a href='https://myanimelist.net/profile/{$malUsername}' target='_blank' rel='noopener noreferrer' class='block text-center text-xs py-1.5 rounded-lg bg-blue-600/15 hover:bg-blue-600/25 text-blue-300 font-semibold border border-blue-500/20 no-underline transition-all'>
                {$viewMalLabel}
            </a>
        </div>";
    }
}
