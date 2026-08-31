<?php

declare(strict_types=1);

namespace App\Plugins\MyAnimeListPlugin\Components;

use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;
use App\View\Components\AbstractComponent;

class MyAnimeListProfileTabComponent extends AbstractComponent
{
    private MalApiClient $client;

    public function __construct(?MalApiClient $client = null)
    {
        $this->client = $client ?? new MalApiClient();
    }

    public function getName(): string
    {
        return 'mal_profile_tab';
    }

    public function getCategory(): string
    {
        return 'profile';
    }

    public function getIcon(): string
    {
        return 'fa-tv';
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

        $stats = !empty($profile->stats_json) ? json_decode($profile->stats_json, true) : [];
        $recentAnime = $stats['recent_anime'] ?? [];
        $title = htmlspecialchars(__('plugins.mal.anime_favorites_title'), ENT_QUOTES, 'UTF-8');

        $html = "<div class='mal-profile-tab-content space-y-4 p-4 rounded-2xl bg-dark-surface border border-dark-border shadow-md'>";
        $html .= "<div class='flex items-center justify-between border-b border-dark-border/60 pb-3'>";
        $html .= "<h3 class='text-sm font-bold text-white m-0 flex items-center gap-2'><i class='fa-solid fa-film text-blue-400'></i><span>{$title}</span></h3>";
        $html .= "<span class='text-xs text-dark-muted font-mono'>MAL: @" . htmlspecialchars($profile->mal_username, ENT_QUOTES, 'UTF-8') . "</span>";
        $html .= "</div>";

        if (!empty($recentAnime)) {
            $html .= "<div class='grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3'>";
            foreach ($recentAnime as $item) {
                $node = $item['node'] ?? [];
                $animeTitle = htmlspecialchars((string)($node['title'] ?? 'Anime'), ENT_QUOTES, 'UTF-8');
                $img = htmlspecialchars((string)($node['main_picture']['medium'] ?? ''), ENT_QUOTES, 'UTF-8');
                $html .= "<div class='bg-dark-bg rounded-xl overflow-hidden border border-dark-border/50 text-center p-2 space-y-1'>";
                if ($img !== '') {
                    $html .= "<img src='{$img}' alt='{$animeTitle}' class='w-full h-28 object-cover rounded-lg' loading='lazy'>";
                }
                $html .= "<p class='text-xs font-semibold text-white truncate m-0 mt-1'>{$animeTitle}</p>";
                $html .= "</div>";
            }
            $html .= "</div>";
        }

        $html .= "</div>";
        return $html;
    }
}
