<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\QueryBuilderInterface;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\Query\JoinClause;
use App\Modules\Discovery\Application\Port\FeedSourceInterface;

class BlogFeedSourceAdapter implements FeedSourceInterface
{
    private ?EntityStoreInterface $em;
    private ?bool $forcedAvailability = null;

    public function __construct(?EntityStoreInterface $em = null)
    {
        $this->em = $em;
    }

    private function getEntityManager(): EntityStoreInterface
    {
        if ($this->em !== null) {
            return $this->em;
        }
        $resolved = function_exists('app') && app()->has(EntityStoreInterface::class)
            ? app(EntityStoreInterface::class)
            : null;
        $this->em = $resolved instanceof EntityStoreInterface ? $resolved : new EntityManager(new Connection());
        return $this->em;
    }

    public function setForcedAvailability(?bool $available): void
    {
        $this->forcedAvailability = $available;
    }

    public function getSourceKey(): string
    {
        return 'blog';
    }

    public function isAvailable(): bool
    {
        if ($this->forcedAvailability !== null) {
            return $this->forcedAvailability;
        }

        if (!class_exists(\App\Plugins\BlogPlugin\BlogPlugin::class)) {
            return false;
        }

        if (function_exists('app') && app()->hasBindingOrInstance(ExtensionFeatureAvailabilityInterface::class)) {
            $availability = app(ExtensionFeatureAvailabilityInterface::class);
            if ($availability instanceof ExtensionFeatureAvailabilityInterface && !$availability->isExtensionActive('blog')) {
                return false;
            }
        }

        try {
            $this->getEntityManager()->query('blog_posts')
                ->limit(1)
                ->get();
            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    public function fetchCandidates(string $tenantId, int $limit = 500, array $options = []): array
    {
        if (!$this->isAvailable()) {
            return [];
        }

        $sort = (string)($options['sort'] ?? 'for_you');
        $now = date('Y-m-d H:i:s');

        $qb = $this->getEntityManager()->query('blog_posts', 'p')
            ->join('blog_post_revisions', function (JoinClause $j): void {
                $j->on('r.id', '=', 'p.published_revision_id');
            }, 'r')
            ->leftJoin('users', 'u.id', '=', 'p.author_id', 'u')
            ->leftJoin('blog_revision_categories', 'rc.revision_id', '=', 'r.id', 'rc')
            ->leftJoin('blog_categories', 'c.id', '=', 'rc.category_id', 'c')
            ->select(
                'p.id',
                'p.tenant_id',
                'p.author_id',
                'p.slug',
                'p.reading_time',
                'p.view_count',
                'p.created_at',
                'p.published_at',
                'r.title',
                'r.excerpt',
                'r.cover_image_path',
                'u.username as author_name',
                'u.avatar as author_avatar',
                'c.id as category_id',
                'c.name as category_name',
                'c.slug as category_slug'
            )
            ->where('p.status', 'published')
            ->where('r.status', 'approved')
            ->whereNotNull('p.published_revision_id')
            ->whereNull('p.deleted_at')
            ->where(function (QueryBuilderInterface $w) use ($now): void {
                $w->whereNull('p.published_at')
                    ->orWhere('p.published_at', '<=', $now);
            });

        if ($tenantId !== 'default') {
            $qb->where('p.tenant_id', $tenantId);
        } else {
            $qb->where(function (QueryBuilderInterface $w): void {
                $w->where('p.tenant_id', 'default')
                    ->orWhereNull('p.tenant_id')
                    ->orWhere('p.tenant_id', '');
            });
        }

        if ($sort === 'latest') {
            $qb->orderBy('COALESCE(p.published_at, p.created_at)', 'DESC');
        } elseif ($sort === 'popular') {
            $qb->orderBy('p.view_count', 'DESC')
                ->orderBy('COALESCE(p.published_at, p.created_at)', 'DESC');
        } else {
            $qb->orderBy('p.id', 'DESC');
        }

        $qb->limit(max(1, min(1000, $limit)));
        $rows = $qb->get();

        $candidates = [];
        foreach ($rows as $row) {
            $postId = (int)$row['id'];
            $createdAt = (string)($row['published_at'] ?? $row['created_at']);
            $candidates[] = [
                'content_type' => 'blog',
                'content_id' => $postId,
                'thread_id' => 0,
                'tenant_id' => (string)$row['tenant_id'],
                'category_id' => (int)($row['category_id'] ?? 0),
                'category_name' => (string)($row['category_name'] ?? (function_exists('__') ? __('feeds.source_blog', [], 'Blog') : 'Blog')),
                'category_slug' => (string)($row['category_slug'] ?? 'blog'),
                'author_id' => (int)$row['author_id'],
                'author_name' => (string)($row['author_name'] ?? (function_exists('__') ? __('feeds.guest', [], 'Misafir') : 'Misafir')),
                'author_avatar' => (string)($row['author_avatar'] ?? ''),
                'title' => (string)($row['title'] ?? ''),
                'slug' => (string)$row['slug'],
                'safe_excerpt' => (string)($row['excerpt'] ?? ''),
                'cover_image' => (string)($row['cover_image_path'] ?? ''),
                'reading_time' => (int)($row['reading_time'] ?? 1),
                'reply_count' => 0,
                'view_count' => (int)$row['view_count'],
                'like_count' => 0,
                'random_key' => random_int(1, 10000),
                'is_pinned' => 0,
                'is_locked' => 0,
                'created_at' => $createdAt,
                'thread_created_at' => $createdAt,
            ];
        }

        return $candidates;
    }

    public function hydrateCards(array $items, int $userId = 0): array
    {
        return $items;
    }
}
