<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Service;

use App\Core\FileLoader;
use App\Core\UploadPathConfig;

class FeedCardPresenter
{
    public function formatCard(array $row): array
    {
        $contentType = (string)($row['content_type'] ?? 'thread');
        $contentId = (int)($row['content_id'] ?? ($row['thread_id'] ?? 0));
        $threadId = $contentType === 'thread' ? $contentId : 0;
        $slug = (string)($row['slug'] ?? '');
        $title = localized_value((string)($row['title'] ?? ''));

        if ($contentType === 'blog') {
            $url = function_exists('route')
                ? route('blog.show', ['slug' => $slug])
                : '/blog/yazi/' . rawurlencode($slug);
        } else {
            $url = function_exists('thread_url')
                ? thread_url(['id' => $threadId, 'slug' => $slug, 'title' => $title])
                : (function_exists('route')
                    ? (!empty($slug) ? route('threads.show', ['slug' => $slug]) : route('threads.show', ['id' => $threadId]))
                    : (!empty($slug) ? '/konu/' . rawurlencode($slug) : '/thread/' . $threadId));
        }

        $authorId = (int)($row['author_id'] ?? 0);
        $authorName = (string)($row['author_name'] ?? (function_exists('__') ? __('feeds.guest') : ''));
        $rawAvatar = (string)($row['author_avatar'] ?? '');
        $authorAvatar = !empty($rawAvatar) ? UploadPathConfig::getAvatarUrl($rawAvatar) : '/assets/images/default-avatar.png';
        $authorUrl = function_exists('route') && $authorId > 0
            ? route('user.profile', ['username' => $authorName !== '' ? $authorName : 'user', 'id' => (string)$authorId])
            : '';

        $categoryId = (int)($row['category_id'] ?? 0);
        $categoryName = localized_value((string)($row['category_name'] ?? (function_exists('__') ? __('feeds.general_category') : '')));
        $categorySlug = (string)($row['category_slug'] ?? '');
        $categoryUrl = function_exists('route') && !empty($categorySlug)
            ? ($contentType === 'blog' ? route('blog.category', ['slug' => $categorySlug]) : route('categories.show', ['slug' => $categorySlug, 'id' => (string)$categoryId]))
            : ($contentType === 'blog' ? '/blog/kategori/' . rawurlencode($categorySlug) : '/kategori/' . rawurlencode($categorySlug));

        $createdAt = (string)($row['thread_created_at'] ?? ($row['content_created_at'] ?? ($row['created_at'] ?? '')));
        $timeAgo = $this->timeAgo($createdAt);

        return [
            'content_type' => $contentType,
            'content_id' => $contentId,
            'content_key' => "{$contentType}:{$contentId}",
            'thread_id' => $threadId,
            'title' => $title,
            'slug' => $slug,
            'url' => $url,
            'safe_excerpt' => localized_value((string)($row['safe_excerpt'] ?? '')),
            'cover_image' => (string)($row['cover_image'] ?? ''),
            'reading_time' => (int)($row['reading_time'] ?? 0),
            'author' => [
                'id' => $authorId,
                'name' => $authorName,
                'avatar' => $authorAvatar,
                'url' => $authorUrl,
            ],
            'category' => [
                'id' => $categoryId,
                'name' => $categoryName,
                'slug' => $categorySlug,
                'url' => $categoryUrl,
            ],
            'stats' => [
                'replies' => (int)($row['reply_count'] ?? 0),
                'views' => (int)($row['view_count'] ?? 0),
                'likes' => (int)($row['like_count'] ?? 0),
                'reading_time' => (int)($row['reading_time'] ?? 0),
            ],
            'created_at' => $createdAt,
            'created_at_human' => $timeAgo,
            'is_discovery' => !empty($row['is_discovery']),
            'reason_code' => (string)($row['reason_code'] ?? 'relevant'),
            'rank_position' => (int)($row['rank_position'] ?? 0),
        ];
    }

    public function renderCardHtml(array $card): string
    {
        if (function_exists('render_partial')) {
            return render_partial('feed-card', ['card' => $card]);
        }
        return FileLoader::capture('theme.default.feed_card', ['card' => $card]);
    }

    public function timeAgo(string $datetime): string
    {
        $time = strtotime($datetime);
        if ($time === false) {
            return $datetime;
        }
        $diff = max(0, time() - $time);

        if ($diff < 60) {
            return function_exists('__') ? (string)__('feeds.time_just_now') : '';
        }
        if ($diff < 3600) {
            $m = (int)($diff / 60);
            return function_exists('__') ? (string)__('feeds.time_minutes_ago', ['count' => $m]) : (string)$m;
        }
        if ($diff < 86400) {
            $h = (int)($diff / 3600);
            return function_exists('__') ? (string)__('feeds.time_hours_ago', ['count' => $h]) : (string)$h;
        }
        if ($diff < 604800) {
            $d = (int)($diff / 86400);
            return function_exists('__') ? (string)__('feeds.time_days_ago', ['count' => $d]) : (string)$d;
        }
        return date('d.m.Y', $time);
    }
}
