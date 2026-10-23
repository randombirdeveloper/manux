<?php

declare(strict_types=1);

namespace App\Core;

use App\Infrastructure\Persistence\DatabaseFeatureFlagRepository;
use Throwable;

final class FeatureFlagManager
{
    private static ?self $instance = null;
    private array $definitions = [];
    private array $overrides = [];
    private array $dbCache = [];
    private ?FeatureFlagRepositoryInterface $repository = null;

    public function __construct(?FeatureFlagRepositoryInterface $repository = null)
    {
        $this->repository = $repository;
        $this->registerDefaultFlags();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }

        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function setRepository(FeatureFlagRepositoryInterface $repository): void
    {
        $this->repository = $repository;
        $this->dbCache = [];
    }

    public function register(FeatureFlagDefinition $definition): void
    {
        $this->definitions[$definition->getName()] = $definition;
    }

    public function setFlag(string $flagName, bool|callable|FeatureFlagDefinition $value): void
    {
        if ($value instanceof FeatureFlagDefinition) {
            $this->definitions[$flagName] = $value;
            unset($this->overrides[$flagName]);
            return;
        }

        $this->overrides[$flagName] = $value;
    }

    public function isEnabled(string $flagName, ?int $userId = null, string|int|null $tenantId = null, array $context = []): bool
    {
        $effectiveTenantId = $tenantId !== null ? (string)$tenantId : 'default';

        if (array_key_exists($flagName, $this->overrides)) {
            $override = $this->overrides[$flagName];
            if (is_bool($override)) {
                return $override;
            }

            if (is_callable($override)) {
                return (bool)$override($userId, $tenantId, $context);
            }
        }

        $dbFlag = $this->lookupDbFlag($flagName, $effectiveTenantId);
        if ($dbFlag !== null) {
            return $dbFlag->evaluate($userId, $effectiveTenantId, $context);
        }

        if (isset($this->definitions[$flagName])) {
            return $this->definitions[$flagName]->evaluate($userId, $effectiveTenantId, $context);
        }

        return false;
    }

    public function getDefinition(string $flagName): ?FeatureFlagDefinition
    {
        return $this->definitions[$flagName] ?? null;
    }

    public function all(?int $userId = null, string|int|null $tenantId = null, array $context = []): array
    {
        $results = [];
        $allKeys = array_unique(array_merge(array_keys($this->definitions), array_keys($this->overrides)));

        foreach ($allKeys as $key) {
            $results[$key] = $this->isEnabled($key, $userId, $tenantId, $context);
        }

        return $results;
    }

    public function reset(): void
    {
        $this->definitions = [];
        $this->overrides = [];
        $this->dbCache = [];
        $this->registerDefaultFlags();
    }

    private function lookupDbFlag(string $flagName, string $tenantId): ?FeatureFlagDefinition
    {
        $cacheKey = $tenantId . ':' . $flagName;
        if (array_key_exists($cacheKey, $this->dbCache)) {
            return $this->dbCache[$cacheKey];
        }

        try {
            $repo = $this->getRepository();
            if ($repo === null) {
                $this->dbCache[$cacheKey] = null;
                return null;
            }

            $definition = $repo->find($flagName, $tenantId);
            $this->dbCache[$cacheKey] = $definition;
            return $definition;
        } catch (Throwable $e) {
            $this->dbCache[$cacheKey] = null;
            return null;
        }
    }

    private function getRepository(): ?FeatureFlagRepositoryInterface
    {
        if ($this->repository !== null) {
            return $this->repository;
        }

        $container = Container::getInstance();
        if ($container !== null && $container->has(FeatureFlagRepositoryInterface::class)) {
            $this->repository = $container->get(FeatureFlagRepositoryInterface::class);
            return $this->repository;
        }

        try {
            $this->repository = new DatabaseFeatureFlagRepository();
            return $this->repository;
        } catch (Throwable $e) {
            $this->repository = null;
            return null;
        }
    }

    private function registerDefaultFlags(): void
    {
        $defaultFlags = [
            'new_editor' => true,
            'graphql_api' => false,
            'ai_moderation' => false,
            'dark_mode_v2' => true,
            'pwa_offline_v2' => true,
            'season_hub' => true,
            'explainable_moderation' => true,
            'personal_feed_v2' => true,
            'unified_search_v2' => true,
            'media_sync_v2' => true,
            'webauthn_passkey' => true,
            'moderation_appeals' => true,
            'advanced_polls' => true,
            'sub_communities' => false,
            'watch_parties' => true,
            'collaborative_lore' => true,
            'advanced_thread_moderation' => false,
            'thread_subscription_levels' => false,
            'auto_close_threads' => false,
            'scheduled_publication' => false,
            'activity_feed' => false,
            'wiki_posts' => false,
            'thread_ratings' => false,
            'notification_sounds' => false,
            'badge_progress' => false,
            'reply_by_email' => false,
        ];

        foreach ($defaultFlags as $name => $enabled) {
            $this->register(new FeatureFlagDefinition($name, $enabled));
        }
    }
}
