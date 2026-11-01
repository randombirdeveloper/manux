<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Services;

use App\Cache\Cache;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSnapshot;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewAvatarProviderInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewSettingsRepositoryInterface;
use App\View\TemplateEngine;
use Psr\SimpleCache\CacheInterface;
use Throwable;

final class OverviewDataService
{
    private OverviewSettingsRepositoryInterface $settingsRepository;
    private OverviewQueryPortInterface $queryPort;
    private OverviewAvatarProviderInterface $avatarProvider;
    private OverviewCacheSubscriber $cacheSubscriber;
    private ?CacheInterface $cache;
    private TemplateEngine $templateEngine;

    public function __construct(
        OverviewSettingsRepositoryInterface $settingsRepository,
        OverviewQueryPortInterface $queryPort,
        OverviewAvatarProviderInterface $avatarProvider,
        ?OverviewCacheSubscriber $cacheSubscriber = null,
        ?CacheInterface $cache = null,
        ?TemplateEngine $templateEngine = null
    ) {
        $this->settingsRepository = $settingsRepository;
        $this->queryPort = $queryPort;
        $this->avatarProvider = $avatarProvider;
        $this->cacheSubscriber = $cacheSubscriber ?? new OverviewCacheSubscriber($cache);
        $this->cache = $cache ?? (function_exists('app') && app()->has(CacheInterface::class) ? app(CacheInterface::class) : new Cache());
        $this->templateEngine = $templateEngine ?? (function_exists('app') && app()->has(TemplateEngine::class) ? app(TemplateEngine::class) : new TemplateEngine());
    }

    public function getSettings(string $tenantKey): OverviewSettings
    {
        return $this->settingsRepository->get($tenantKey);
    }

    public function saveSettings(string $tenantKey, OverviewSettings $settings): void
    {
        $this->settingsRepository->save($tenantKey, $settings);
        $this->cacheSubscriber->incrementTenantVersion($tenantKey);
    }

    public function resetSettings(string $tenantKey): void
    {
        $this->settingsRepository->reset($tenantKey);
        $this->cacheSubscriber->incrementTenantVersion($tenantKey);
    }

    public function getSnapshot(
        string $tenantKey,
        int $visitorRoleId,
        ?OverviewSettings $customSettings = null,
        bool $skipCache = false
    ): OverviewSnapshot {
        $settings = $customSettings ?? $this->getSettings($tenantKey);
        $activeBlocks = $settings->getActiveBlocks();

        if (empty($activeBlocks)) {
            return new OverviewSnapshot($tenantKey, [], date('Y-m-d H:i:s'));
        }

        $version = $this->cacheSubscriber->getTenantVersion($tenantKey);
        $settingsHash = md5($settings->toJson());
        $locale = function_exists('current_locale') ? (string)current_locale() : 'tr';
        $cacheKey = "forum_overview_{$tenantKey}_r{$visitorRoleId}_l{$locale}_h{$settingsHash}_v{$version}";

        if (!$skipCache && $settings->cacheTtlSeconds > 0 && $this->cache !== null) {
            try {
                $cached = $this->cache->get($cacheKey);
                if (is_array($cached) && isset($cached['data'], $cached['time'])) {
                    return new OverviewSnapshot($tenantKey, $cached['data'], $cached['time']);
                }
            } catch (Throwable) {
                $cached = null;
            }
        }

        $query = new OverviewQuery(
            tenantKey: $tenantKey,
            visitorRoleId: $visitorRoleId,
            blocks: $activeBlocks,
            limits: $settings->perBlockLimits,
            categoryFilterMode: $settings->categoryFilterMode,
            categoryFilterIds: $settings->categoryFilterIds,
            popularityPeriodDays: $settings->popularityPeriodDays,
            onlineWindowMinutes: $settings->onlineWindowMinutes
        );

        $snapshot = $this->queryPort->fetch($query);

        if (!$skipCache && $settings->cacheTtlSeconds > 0 && $this->cache !== null) {
            try {
                $this->cache->set($cacheKey, [
                    'data' => $snapshot->all(),
                    'time' => $snapshot->generatedAt,
                ], $settings->cacheTtlSeconds);
            } catch (Throwable) {
                $cacheKey = '';
            }
        }

        return $snapshot;
    }

    public function renderOverview(
        string $tenantKey,
        int $visitorRoleId,
        string $locale = 'en',
        ?OverviewSettings $customSettings = null,
        bool $skipCache = false,
        string $instanceKey = 'primary'
    ): string {
        $settings = $customSettings ?? $this->getSettings($tenantKey);
        $snapshot = $this->getSnapshot($tenantKey, $visitorRoleId, $settings, $skipCache);
        $version = $this->cacheSubscriber->getTenantVersion($tenantKey);
        $settingsHash = md5($settings->toJson());
        $dataHash = md5((string)json_encode($snapshot->all()));
        $slotSignature = $this->resolveAvatarSlotSignature();
        $htmlCacheKey = "forum_overview_html_{$tenantKey}_r{$visitorRoleId}_l{$locale}_i{$instanceKey}_h{$settingsHash}_d{$dataHash}_s{$slotSignature}_v{$version}";
        $canCacheHtml = !$skipCache
            && $settings->cacheTtlSeconds > 0
            && $this->cache !== null
            && $slotSignature !== null;

        if ($canCacheHtml) {
            try {
                $cachedHtml = $this->cache->get($htmlCacheKey);
                if (is_string($cachedHtml) && $cachedHtml !== '') {
                    return $cachedHtml;
                }
            } catch (Throwable) {
                $cachedHtml = null;
            }
        }

        $html = $this->templateEngine->render('plugin.forum_overview::public/shell', [
            'settings' => $settings,
            'snapshot' => $snapshot,
            'avatarProvider' => $this->avatarProvider,
            'tenantKey' => $tenantKey,
            'locale' => $locale,
            'templateEngine' => $this->templateEngine,
            'instanceKey' => $instanceKey,
        ]);

        if ($canCacheHtml && $html !== '') {
            try {
                $this->cache->set($htmlCacheKey, $html, $settings->cacheTtlSeconds);
            } catch (Throwable) {
                $htmlCacheKey = '';
            }
        }

        return $html;
    }

    private function resolveAvatarSlotSignature(): ?string
    {
        $slots = \App\View\SlotRegistry::getSlots()['user.avatar'] ?? [];
        if ($slots === []) {
            return 'none';
        }

        $parts = [];
        foreach ($slots as $priority => $items) {
            foreach ($items as $item) {
                $handler = $item['handler'] ?? ($item['template'] ?? null);
                if (!is_string($handler)) {
                    return null;
                }
                $parts[] = $priority . ':' . $handler;
            }
        }

        return md5(implode('|', $parts));
    }

    public function getAvatarProvider(): OverviewAvatarProviderInterface
    {
        return $this->avatarProvider;
    }

    public function getTemplateEngine(): TemplateEngine
    {
        return $this->templateEngine;
    }
}
