<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Container;
use App\Core\Path;
use App\Enums\ExternalListPlatform;
use App\Modules\Experience\Domain\Repository\MalProfileRepositoryInterface;
use App\Modules\Operations\Domain\Repository\SettingsRepositoryInterface;
use App\Plugins\AniListPlugin\Services\AniListApiClient;
use App\Plugins\KitsuPlugin\Services\KitsuApiClient;
use App\Plugins\MyAnimeListPlugin\Entities\MalProfile;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;
use Throwable;

final class ExternalMediaListAccountService
{
    private ?SettingsRepositoryInterface $settings;
    private ?MalProfileRepositoryInterface $malProfiles;
    private AniListApiClient $aniListClient;
    private KitsuApiClient $kitsuClient;
    private MalApiClient $malClient;
    private string $storageDir;

    public function __construct(
        ?SettingsRepositoryInterface $settings = null,
        ?MalProfileRepositoryInterface $malProfiles = null,
        ?AniListApiClient $aniListClient = null,
        ?KitsuApiClient $kitsuClient = null,
        ?MalApiClient $malClient = null,
        ?string $storageDir = null
    ) {
        $container = class_exists(Container::class) ? Container::getInstance() : null;
        $this->settings = $settings ?? ($container !== null && $container->has(SettingsRepositoryInterface::class)
            ? $container->get(SettingsRepositoryInterface::class)
            : null);
        $this->malProfiles = $malProfiles ?? ($container !== null && $container->has(MalProfileRepositoryInterface::class)
            ? $container->get(MalProfileRepositoryInterface::class)
            : null);
        $this->aniListClient = $aniListClient ?? ($container !== null && $container->has(AniListApiClient::class)
            ? $container->get(AniListApiClient::class)
            : new AniListApiClient());
        $this->kitsuClient = $kitsuClient ?? ($container !== null && $container->has(KitsuApiClient::class)
            ? $container->get(KitsuApiClient::class)
            : new KitsuApiClient());
        $this->malClient = $malClient ?? ($container !== null && $container->has(MalApiClient::class)
            ? $container->get(MalApiClient::class)
            : new MalApiClient($this->malProfiles));
        $this->storageDir = $storageDir ?? Path::storage('framework/external_lists');
    }

    public function linkAccount(int $userId, string|ExternalListPlatform $platform, string $externalUsername, int $maxEntries = 24): array
    {
        $resolvedPlatform = $platform instanceof ExternalListPlatform
            ? $platform
            : ExternalListPlatform::tryFromInput($platform);

        $cleanUsername = trim($externalUsername);
        if ($userId <= 0 || $resolvedPlatform === null || $cleanUsername === '') {
            return ['success' => false, 'error' => (string)__('theme.profile.external_invalid_input')];
        }

        $fetchResult = match ($resolvedPlatform) {
            ExternalListPlatform::AniList => $this->aniListClient->fetchUserProfileAndLists($cleanUsername, $maxEntries),
            ExternalListPlatform::Kitsu => $this->kitsuClient->fetchUserProfileAndLists($cleanUsername, $maxEntries),
            ExternalListPlatform::MyAnimeList => $this->malClient->fetchUserProfileAndLists($cleanUsername, $maxEntries),
        };

        $fetchedData = (array)($fetchResult['data'] ?? []);
        $resolvedUsername = (string)($fetchedData['username'] ?? $cleanUsername);

        $accountPayload = [
            'provider' => $resolvedPlatform->value,
            'label' => $resolvedPlatform->label(),
            'icon' => $resolvedPlatform->icon(),
            'badge_class' => $resolvedPlatform->badgeClass(),
            'username' => $resolvedUsername,
            'profile_url' => (string)($fetchedData['profile_url'] ?? $resolvedPlatform->profileUrl($resolvedUsername)),
            'anime_count' => (int)($fetchedData['anime_count'] ?? 0),
            'manga_count' => (int)($fetchedData['manga_count'] ?? 0),
            'mean_score' => (float)($fetchedData['mean_score'] ?? 0.0),
            'days_watched' => (float)($fetchedData['days_watched'] ?? 0.0),
            'anime_list' => array_values((array)($fetchedData['anime_list'] ?? [])),
            'manga_list' => array_values((array)($fetchedData['manga_list'] ?? [])),
            'synced_at' => (string)($fetchedData['synced_at'] ?? date('Y-m-d H:i:s')),
        ];

        $accounts = $this->getUserExternalAccounts($userId);
        $accounts[$resolvedPlatform->value] = $accountPayload;
        $this->saveUserExternalAccounts($userId, $accounts);

        if ($resolvedPlatform === ExternalListPlatform::MyAnimeList) {
            $this->syncLegacyMalProfile($userId, $accountPayload);
        }

        return [
            'success' => true,
            'account' => $accountPayload,
            'accounts' => $accounts,
        ];
    }

    public function syncAccounts(int $userId, ?string $platformFilter = null, int $maxEntries = 24): array
    {
        if ($userId <= 0) {
            return ['success' => false, 'accounts' => []];
        }

        $accounts = $this->getUserExternalAccounts($userId);
        if (empty($accounts)) {
            return ['success' => false, 'error' => (string)__('theme.profile.no_external_lists'), 'accounts' => []];
        }

        $targetPlatform = ($platformFilter !== null && trim($platformFilter) !== '')
            ? ExternalListPlatform::tryFromInput($platformFilter)
            : null;

        foreach ($accounts as $key => $account) {
            $platform = ExternalListPlatform::tryFromInput((string)$key);
            if ($platform === null) {
                continue;
            }
            if ($targetPlatform !== null && $platform !== $targetPlatform) {
                continue;
            }
            $username = trim((string)($account['username'] ?? ''));
            if ($username !== '') {
                $this->linkAccount($userId, $platform, $username, $maxEntries);
            }
        }

        return [
            'success' => true,
            'accounts' => $this->getUserExternalAccounts($userId),
        ];
    }

    public function unlinkAccount(int $userId, string|ExternalListPlatform $platform): bool
    {
        $resolvedPlatform = $platform instanceof ExternalListPlatform
            ? $platform
            : ExternalListPlatform::tryFromInput($platform);

        if ($userId <= 0 || $resolvedPlatform === null) {
            return false;
        }

        $accounts = $this->getUserExternalAccounts($userId);
        unset($accounts[$resolvedPlatform->value]);
        $this->saveUserExternalAccounts($userId, $accounts);

        if ($resolvedPlatform === ExternalListPlatform::MyAnimeList && $this->malProfiles !== null) {
            try {
                $existing = $this->malProfiles->findByUserId($userId);
                if ($existing instanceof MalProfile) {
                    $this->malProfiles->delete($existing);
                }
            } catch (Throwable) {
                $existing = null;
            }
        }

        return true;
    }

    public function getUserExternalAccounts(int $userId): array
    {
        if ($userId <= 0) {
            return [];
        }

        $accounts = $this->loadStoredAccounts($userId);

        if (!isset($accounts[ExternalListPlatform::MyAnimeList->value]) && $this->malProfiles !== null) {
            try {
                $legacyMal = $this->malProfiles->findByUserId($userId);
                if ($legacyMal instanceof MalProfile && trim($legacyMal->mal_username) !== '') {
                    $stats = !empty($legacyMal->stats_json) ? (array)json_decode($legacyMal->stats_json, true) : [];
                    $accounts[ExternalListPlatform::MyAnimeList->value] = [
                        'provider' => ExternalListPlatform::MyAnimeList->value,
                        'label' => ExternalListPlatform::MyAnimeList->label(),
                        'icon' => ExternalListPlatform::MyAnimeList->icon(),
                        'badge_class' => ExternalListPlatform::MyAnimeList->badgeClass(),
                        'username' => $legacyMal->mal_username,
                        'profile_url' => ExternalListPlatform::MyAnimeList->profileUrl($legacyMal->mal_username),
                        'anime_count' => $legacyMal->anime_count,
                        'manga_count' => $legacyMal->manga_count,
                        'mean_score' => $legacyMal->mean_score,
                        'days_watched' => $legacyMal->days_watched,
                        'anime_list' => (array)($stats['anime_list'] ?? []),
                        'manga_list' => (array)($stats['manga_list'] ?? []),
                        'synced_at' => (string)($legacyMal->last_synced_at ?? ''),
                    ];
                }
            } catch (Throwable) {
                $legacyMal = null;
            }
        }

        return $accounts;
    }

    private function loadStoredAccounts(int $userId): array
    {
        $settingKey = $this->settingKey($userId);
        if ($this->settings !== null) {
            try {
                $setting = $this->settings->findByKey($settingKey);
                if ($setting !== null && is_string($setting->value_text) && $setting->value_text !== '') {
                    $decoded = json_decode($setting->value_text, true);
                    if (is_array($decoded)) {
                        return $decoded;
                    }
                }
            } catch (Throwable) {
                $setting = null;
            }
        }

        $filePath = $this->filePath($userId);
        if (is_file($filePath)) {
            $raw = @file_get_contents($filePath);
            if (is_string($raw) && $raw !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    private function saveUserExternalAccounts(int $userId, array $accounts): void
    {
        $encoded = json_encode($accounts, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if (!is_string($encoded)) {
            return;
        }

        if ($this->settings !== null) {
            try {
                $this->settings->upsert($this->settingKey($userId), $encoded);
            } catch (Throwable) {
                $this->settings = null;
            }
        }

        if (!is_dir($this->storageDir)) {
            @mkdir($this->storageDir, 0775, true);
        }
        @file_put_contents($this->filePath($userId), $encoded, LOCK_EX);
    }

    private function syncLegacyMalProfile(int $userId, array $accountPayload): void
    {
        if ($this->malProfiles === null) {
            return;
        }
        try {
            $profile = $this->malProfiles->findByUserId($userId) ?? new MalProfile();
            $profile->user_id = $userId;
            $profile->mal_username = (string)$accountPayload['username'];
            $profile->anime_count = (int)$accountPayload['anime_count'];
            $profile->manga_count = (int)$accountPayload['manga_count'];
            $profile->mean_score = (float)$accountPayload['mean_score'];
            $profile->days_watched = (float)$accountPayload['days_watched'];
            $profile->last_synced_at = (string)$accountPayload['synced_at'];
            $encoded = json_encode($accountPayload, JSON_UNESCAPED_UNICODE);
            $profile->stats_json = is_string($encoded) ? $encoded : '{}';
            $this->malProfiles->save($profile);
        } catch (Throwable) {
            $profile = null;
        }
    }

    private function settingKey(int $userId): string
    {
        return "external_media_accounts_user_{$userId}";
    }

    private function filePath(int $userId): string
    {
        return rtrim($this->storageDir, '/\\') . "/user_{$userId}.json";
    }
}
