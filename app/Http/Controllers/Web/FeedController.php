<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Feed\FeedQueryService;
use App\Core\Config;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Seo\Feed\AtomFeedBuilder;

final class FeedController
{
    private string $baseUrl;

    public function __construct(
        private readonly FeedQueryService $queryService,
        private readonly AtomFeedBuilder $builder,
        string $baseUrl = ''
    ) {
        $this->baseUrl = $baseUrl !== '' ? rtrim($baseUrl, '/') : rtrim((string)Config::get('app.url', 'http://localhost'), '/');
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $threads = $this->queryService->getRecentThreads(20);
        $entries = array_map(function (array $t): array {
            return [
                'id' => $this->baseUrl . '/threads/' . ($t['id'] ?? 0),
                'title' => (string)($t['title'] ?? ''),
                'url' => $this->baseUrl . '/threads/' . ($t['id'] ?? 0),
                'updated_at' => (string)($t['updated_at'] ?? $t['created_at'] ?? date('c')),
                'author' => (string)($t['author'] ?? 'Anonymous'),
                'content' => (string)($t['title'] ?? ''),
            ];
        }, $threads);

        $xml = $this->builder->build(
            $this->baseUrl . '/feed',
            __('feeds.title.site'),
            $this->baseUrl,
            $this->baseUrl . '/feed',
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

        $entries = array_map(function (array $t): array {
            return [
                'id' => $this->baseUrl . '/threads/' . ($t['id'] ?? 0),
                'title' => (string)($t['title'] ?? ''),
                'url' => $this->baseUrl . '/threads/' . ($t['id'] ?? 0),
                'updated_at' => (string)($t['updated_at'] ?? $t['created_at'] ?? date('c')),
                'author' => (string)($t['author'] ?? 'Anonymous'),
                'content' => (string)($t['title'] ?? ''),
            ];
        }, $threads);

        $xml = $this->builder->build(
            $this->baseUrl . '/feed/category/' . rawurlencode($slug),
            __('feeds.title.category', ['category' => (string)$catName]),
            $this->baseUrl . '/categories/' . rawurlencode($slug),
            $this->baseUrl . '/feed/category/' . rawurlencode($slug),
            $entries
        );

        return $this->respondWithConditionalCache($request, $xml);
    }

    public function thread(Psr7Request $request, array $vars = []): Psr7Response
    {
        $threadId = (int)($vars['id'] ?? 0);
        $posts = $this->queryService->getThreadReplies($threadId, 50);
        $threadTitle = $posts[0]['thread_title'] ?? ('#' . $threadId);

        $entries = array_map(function (array $p): array {
            return [
                'id' => $this->baseUrl . '/posts/' . ($p['id'] ?? 0),
                'title' => __('feeds.entry.reply_by', ['author' => (string)($p['author'] ?? 'Anonymous')]),
                'url' => $this->baseUrl . '/threads/' . ($p['thread_id'] ?? 0) . '#post-' . ($p['id'] ?? 0),
                'updated_at' => (string)($p['updated_at'] ?? $p['created_at'] ?? date('c')),
                'author' => (string)($p['author'] ?? 'Anonymous'),
                'content' => (string)($p['content'] ?? ''),
            ];
        }, $posts);

        $xml = $this->builder->build(
            $this->baseUrl . '/feed/thread/' . $threadId,
            __('feeds.title.thread', ['thread' => (string)$threadTitle]),
            $this->baseUrl . '/threads/' . $threadId,
            $this->baseUrl . '/feed/thread/' . $threadId,
            $entries
        );

        return $this->respondWithConditionalCache($request, $xml);
    }

    private function respondWithConditionalCache(Psr7Request $request, string $xml): Psr7Response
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
            'Content-Type' => 'application/atom+xml; charset=utf-8',
            'ETag' => $etag,
            'Cache-Control' => 'public, max-age=300',
        ], $xml);
    }
}
