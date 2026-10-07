<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;

final class FeedBlogDetailsFetcher
{
    public function fetch(
        Connection $conn,
        array $blogPostIds,
        string $tenantId
    ): array {
        if (empty($blogPostIds)) {
            return [];
        }

        try {
            (new QueryBuilder($conn))->table('blog_posts')->limit(1)->get();
        } catch (\Throwable) {
            return [];
        }

        $now = date('Y-m-d H:i:s');
        $qb = (new QueryBuilder($conn))
            ->table('blog_posts', 'p')
            ->join('blog_post_revisions', 'r.id', '=', 'p.published_revision_id', 'r')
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
            ->whereIn('p.id', array_values($blogPostIds))
            ->where('p.status', 'published')
            ->where('r.status', 'approved')
            ->whereNotNull('p.published_revision_id')
            ->whereNull('p.deleted_at')
            ->where(function (QueryBuilder $q) use ($now): void {
                $q->whereNull('p.published_at')->orWhere('p.published_at', '<=', $now);
            });

        if ($tenantId !== 'default') {
            $qb->where('p.tenant_id', $tenantId);
        } else {
            $qb->where(function (QueryBuilder $q): void {
                $q->where('p.tenant_id', 'default')
                  ->orWhereNull('p.tenant_id')
                  ->orWhere('p.tenant_id', '');
            });
        }

        $rows = $qb->get();
        $map = [];
        foreach ($rows as $row) {
            $postId = (int)$row['id'];
            $createdAt = (string)($row['published_at'] ?? $row['created_at']);
            $authorName = (string)($row['author_name'] ?? (function_exists('__') ? __('feeds.guest', [], 'Misafir') : 'Misafir'));
            $catName = (string)($row['category_name'] ?? (function_exists('__') ? __('feeds.source_blog', [], 'Blog') : 'Blog'));
            $map[$postId] = [
                'content_type' => 'blog', 'content_id' => $postId, 'thread_id' => 0,
                'slug' => (string)$row['slug'], 'title' => (string)($row['title'] ?? ''),
                'safe_excerpt' => (string)($row['excerpt'] ?? ''), 'cover_image' => (string)($row['cover_image_path'] ?? ''),
                'reading_time' => (int)($row['reading_time'] ?? 1), 'author_id' => (int)$row['author_id'],
                'author_name' => $authorName, 'author_avatar' => (string)($row['author_avatar'] ?? ''),
                'category_id' => (int)($row['category_id'] ?? 0), 'category_name' => $catName,
                'category_slug' => (string)($row['category_slug'] ?? 'blog'),
                'thread_created_at' => $createdAt, 'created_at' => $createdAt,
                'reply_count' => 0, 'view_count' => (int)$row['view_count'], 'like_count' => 0,
            ];
        }

        return $map;
    }
}
