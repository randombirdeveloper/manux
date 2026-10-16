<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Feed\FeedQueryService;
use App\Core\Config;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Seo\Feed\AtomFeedBuilder;
use App\Seo\Feed\RssFeedBuilder;

final class FeedController
{
    private string $baseUrl;

    public function __construct(
        private readonly FeedQueryService $queryService,
        private readonly AtomFeedBuilder $builder,
        string $baseUrl = '',
        private ?RssFeedBuilder $rssBuilder = null
    ) {
        $this->baseUrl = $baseUrl !== '' ? rtrim($baseUrl, '/') : rtrim((string)Config::get('app.url', 'http://localhost'), '/');
        $this->rssBuilder ??= new RssFeedBuilder();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->queryService->getRecentThreads(20);
        $contentAccess = class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)
            ? \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class)
            : null;
        $curUid = current_user_id() ?? 0;

        $entries = array_map(function (array $t) use ($contentAccess, $curUid): array {
            $tId = (int)($t['id'] ?? 0);
            $threadPath = function_exists('thread_url') ? thread_url($t) : route('threads.show', ['id' => $tId]);
            $entryUrl = str_starts_with($threadPath, 'http://') || str_starts_with($threadPath, 'https://')
                ? $threadPath
                : $this->baseUrl . $threadPath;
            $rawTitle = function_exists('localized_value') ? localized_value($t['title'] ?? '') : (string)($t['title'] ?? '');
            $content = $rawTitle;
            if ($contentAccess !== null && $tId > 0) {
                $content = $contentAccess->maskAdultExcerpt($content, $tId, $curUid);
            }
            return [
                'id' => $entryUrl,
                'title' => $rawTitle,
                'url' => $entryUrl,
                'updated_at' => (string)($t['updated_at'] ?? $t['created_at'] ?? date('c')),
                'author' => (string)($t['author'] ?? 'Anonymous'),
                'content' => $content,
            ];
        }, $threads);

        $feedPath = route_path('feed.index');
        $xml = $this->builder->build(
            $this->baseUrl . $feedPath,
            __('feeds.title.site'),
            $this->baseUrl,
            $this->baseUrl . $feedPath,
            $entries,
            __('feeds.description.site')
        );

        return $this->respondWithConditionalCache($request, $xml);
    }

    public function category(Psr7Request $request, array $vars = []): Psr7Response
    {
        $slug = (string)($vars['slug'] ?? '');
        $threads = $this->queryService->getCategoryThreads($slug, 20);
        $catName = $threads[0]['category_name'] ?? $slug;
        $contentAccess = class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)
            ? \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class)
            : null;
        $curUid = current_user_id() ?? 0;

        $entries = array_map(function (array $t) use ($contentAccess, $curUid): array {
            $tId = (int)($t['id'] ?? 0);
            $threadPath = route_path('threads.show', ['id' => $tId, 'slug' => ($t['slug'] ?? $tId)]);
            $entryUrl = str_starts_with($threadPath, 'http://') || str_starts_with($threadPath, 'https://')
                ? $threadPath
                : $this->baseUrl . $threadPath;
            $rawTitle = function_exists('localized_value') ? localized_value($t['title'] ?? '') : (string)($t['title'] ?? '');
            $content = $rawTitle;
            if ($contentAccess !== null && $tId > 0) {
                $content = $contentAccess->maskAdultExcerpt($content, $tId, $curUid);
            }
            return [
                'id' => $entryUrl,
                'title' => $rawTitle,
                'url' => $entryUrl,
                'updated_at' => (string)($t['updated_at'] ?? $t['created_at'] ?? date('c')),
                'author' => (string)($t['author'] ?? 'Anonymous'),
                'content' => $content,
            ];
        }, $threads);

        $categoryUrl = route_path('categories.show', ['slug' => $slug]);
        $feedCategoryPath = route_path('feed.category', ['slug' => $slug]);
        $xml = $this->builder->build(
            $this->baseUrl . $feedCategoryPath,
            __('feeds.title.category', ['category' => (string)$catName]),
            $this->baseUrl . $categoryUrl,
            $this->baseUrl . $feedCategoryPath,
            $entries
        );

        return $this->respondWithConditionalCache($request, $xml);
    }

    public function thread(Psr7Request $request, array $vars = []): Psr7Response
    {
        $threadId = (int)($vars['id'] ?? 0);
        if ($threadId > 0 && class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)) {
            $contentAccess = \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class);
            if (!$contentAccess->canAccessThread(current_user_id() ?? 0, $threadId)) {
                return new Psr7Response(403, ['Content-Type' => 'application/atom+xml; charset=UTF-8'], '');
            }
        }
        $posts = $this->queryService->getThreadReplies($threadId, 50);
        $threadTitle = $posts[0]['thread_title'] ?? ('#' . $threadId);
        $threadPath = route_path('threads.show', ['id' => $threadId, 'slug' => $threadTitle]);

        $entries = array_map(function (array $p) use ($threadPath): array {
            return [
                'id' => $this->baseUrl . '/posts/' . ($p['id'] ?? 0),
                'title' => __('feeds.entry.reply_by', ['author' => (string)($p['author'] ?? 'Anonymous')]),
                'url' => $this->baseUrl . $threadPath . '#post-' . ($p['id'] ?? 0),
                'updated_at' => (string)($p['updated_at'] ?? $p['created_at'] ?? date('c')),
                'author' => (string)($p['author'] ?? 'Anonymous'),
                'content' => (string)($p['content'] ?? ''),
            ];
        }, $posts);

        $feedThreadPath = function_exists('route_path') ? route_path('feed.thread', ['id' => $threadId]) : '/feed/thread/' . $threadId;
        $xml = $this->builder->build(
            $this->baseUrl . $feedThreadPath,
            __('feeds.title.thread', ['thread' => (string)$threadTitle]),
            $this->baseUrl . $threadPath,
            $this->baseUrl . $feedThreadPath,
            $entries
        );

        return $this->respondWithConditionalCache($request, $xml);
    }

    public function rss(Psr7Request $request): Psr7Response
    {
        $threads = $this->queryService->getRecentThreads(20);
        $contentAccess = class_exists(\App\Core\Container::class) && \App\Core\Container::getInstance()->has(\App\Application\Contracts\ContentAccessConstraintInterface::class)
            ? \App\Core\Container::getInstance()->get(\App\Application\Contracts\ContentAccessConstraintInterface::class)
            : null;
        $curUid = current_user_id() ?? 0;

        $entries = array_map(function (array $t) use ($contentAccess, $curUid): array {
            $tId = (int)($t['id'] ?? 0);
            $threadPath = function_exists('thread_url') ? thread_url($t) : route('threads.show', ['id' => $tId]);
            $entryUrl = str_starts_with($threadPath, 'http://') || str_starts_with($threadPath, 'https://')
                ? $threadPath
                : $this->baseUrl . $threadPath;
            $rawTitle = function_exists('localized_value') ? localized_value($t['title'] ?? '') : (string)($t['title'] ?? '');
            $content = $rawTitle;
            if ($contentAccess !== null && $tId > 0) {
                $content = $contentAccess->maskAdultExcerpt($content, $tId, $curUid);
            }
            return [
                'id' => $entryUrl,
                'title' => $rawTitle,
                'url' => $entryUrl,
                'updated_at' => (string)($t['updated_at'] ?? $t['created_at'] ?? date('c')),
                'author' => (string)($t['author'] ?? 'Anonymous'),
                'content' => $content,
            ];
        }, $threads);

        $feedRssPath = function_exists('route_path') && \App\Core\Routing\RouteCatalog::getDefaultInstance()->has('feed.rss')
            ? route_path('feed.rss')
            : '/feed/rss';

        $xml = $this->rssBuilder->build(
            (string)__('feeds.title.site'),
            $this->baseUrl,
            $this->baseUrl . $feedRssPath,
            $entries,
            (string)__('feeds.description.site')
        );

        return $this->respondWithConditionalCache($request, $xml, 'application/rss+xml; charset=utf-8');
    }

    private function respondWithConditionalCache(Psr7Request $request, string $xml, string $contentType = 'application/atom+xml; charset=utf-8'): Psr7Response
    {
        $etag = '"' . md5($xml) . '"';
        $clientEtag = trim($request->getHeaderLine('If-None-Match'));

        if ($clientEtag !== '' && ($clientEtag === $etag || $clientEtag === trim($etag, '"'))) {
            return new Psr7Response(304, [
                'ETag' => $etag,
                'Cache-Control' => 'public, max-age=300',
            ]);
        }

        return new Psr7Response(200, [
            'Content-Type' => $contentType,
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=300',
        ], $xml);
    }
}
