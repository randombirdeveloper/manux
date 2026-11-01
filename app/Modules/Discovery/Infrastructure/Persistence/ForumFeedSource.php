<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\QueryBuilderInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\Query\JoinClause;
use App\Modules\Discovery\Application\Port\FeedSourceInterface;
use App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer;
use App\Modules\Discovery\Domain\Enums\FeedSortMode;
use App\Modules\Discovery\Domain\Enums\FeedSourceType;

class ForumFeedSource implements FeedSourceInterface
{
    private ?EntityStoreInterface $em;
    private ?FeedTopicFeatureIndexer $indexer;

    public function __construct(?EntityStoreInterface $em = null, ?FeedTopicFeatureIndexer $indexer = null)
    {
        $this->em = $em;
        $this->indexer = $indexer;
    }

    private function getEntityManager(): EntityStoreInterface
    {
        return $this->em ??= (function_exists('app') && app()->has(EntityStoreInterface::class)
            ? app(EntityStoreInterface::class)
            : (function_exists('app') && app()->has(EntityManager::class)
                ? app(EntityManager::class)
                : new EntityManager(new Connection())));
    }

    private function getIndexer(): FeedTopicFeatureIndexer
    {
        return $this->indexer ??= new FeedTopicFeatureIndexer($this->getEntityManager());
    }

    public function getSourceKey(): string
    {
        return FeedSourceType::FORUM->value;
    }

    public function isAvailable(): bool
    {
        return true;
    }

    public function fetchCandidates(string $tenantId, int $limit = 500, array $options = []): array
    {
        $em = $this->getEntityManager();
        $indexer = $this->getIndexer();
        $numericTenantId = $indexer->resolveNumericTenantId($tenantId);

        if ($tenantId !== 'default' && $numericTenantId === null) {
            return [];
        }

        $sortMode = FeedSortMode::fromOrDefault((string)($options['sort'] ?? FeedSortMode::FOR_YOU->value));

        $builder = $em->query('feed_topic_features', 'f')
            ->select('f.*', 'c.name as category_name', 'c.slug as category_slug')
            ->join('categories', 'c.id', '=', 'f.category_id', 'c')
            ->join('threads', function (JoinClause $j): void {
                $j->on('t.id', '=', 'f.thread_id')->whereNull('t.deleted_at');
            }, null, null, 't')
            ->where('f.tenant_id', $tenantId)
            ->where('c.is_active', 1);

        if ($tenantId === 'default') {
            if ($numericTenantId !== null) {
                $builder->where(function (QueryBuilderInterface $q) use ($numericTenantId): void {
                    $q->where('t.tenant_id', $numericTenantId)->orWhereNull('t.tenant_id');
                })->where(function (QueryBuilderInterface $q) use ($numericTenantId): void {
                    $q->where('c.tenant_id', $numericTenantId)->orWhereNull('c.tenant_id');
                });
            } else {
                $builder->where(function (QueryBuilderInterface $q): void {
                    $q->whereNull('t.tenant_id')->orWhere('t.tenant_id', 1);
                })->where(function (QueryBuilderInterface $q): void {
                    $q->whereNull('c.tenant_id')->orWhere('c.tenant_id', 1);
                });
            }
        } else {
            $builder->where('t.tenant_id', $numericTenantId)
                ->where('c.tenant_id', $numericTenantId);
        }

        if ($sortMode === FeedSortMode::LATEST) {
            $builder->orderBy('f.thread_created_at', 'DESC');
        } elseif ($sortMode === FeedSortMode::POPULAR) {
            $builder->orderBy('f.reply_count', 'DESC')
                ->orderBy('f.view_count', 'DESC')
                ->orderBy('f.thread_created_at', 'DESC');
        } else {
            $builder->orderBy('f.thread_id', 'DESC');
        }

        $rows = $builder->limit(max(1, min(1000, $limit)))->get();

        if (empty($rows)) {
            $indexer->ensureTopicFeatures($tenantId);
            $rows = $builder->limit(max(1, min(1000, $limit)))->get();
        }

        $candidates = [];
        foreach ($rows as $row) {
            $candidates[] = [
                'content_type' => 'thread',
                'content_id' => (int)$row['thread_id'],
                'thread_id' => (int)$row['thread_id'],
                'tenant_id' => (string)$row['tenant_id'],
                'category_id' => (int)$row['category_id'],
                'category_name' => localized_value((string)($row['category_name'] ?? '')),
                'category_slug' => (string)($row['category_slug'] ?? ''),
                'author_id' => (int)$row['author_id'],
                'title' => localized_value((string)$row['title']),
                'slug' => (string)$row['slug'],
                'reply_count' => (int)$row['reply_count'],
                'view_count' => (int)$row['view_count'],
                'thread_created_at' => (string)$row['thread_created_at'],
                'last_activity_at' => (string)($row['last_activity_at'] ?? $row['updated_at'] ?? $row['thread_created_at'] ?? ''),
                'source_type' => FeedSourceType::FORUM->value,
                'source' => FeedSourceType::FORUM->value,
                'score' => 1.0,
            ];
        }

        return $candidates;
    }

    public function hydrateCards(array $items, int $userId = 0): array
    {
        return $items;
    }
}
