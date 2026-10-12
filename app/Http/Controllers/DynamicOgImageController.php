<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Psr7Response;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class DynamicOgImageController
{
    public function __construct(
        private readonly ?ThreadRepositoryInterface $threads = null,
        private readonly ?CategoryRepositoryInterface $categories = null,
        private readonly ?UserRepositoryInterface $users = null
    ) {
    }

    public function thread(ServerRequestInterface $request): ResponseInterface
    {
        $threadId = (int)($request->getAttribute('id') ?? $request->getAttribute('threadId') ?? 0);
        $thread = $this->findThread($threadId);

        if ($thread === null) {
            return new Psr7Response(404, ['Content-Type' => 'text/plain'], __('errors.not_found'));
        }

        $category = $this->findCategory((int)($thread->category_id ?? 0));
        $author = $this->findUser((int)($thread->user_id ?? 0));

        $title = (string)($thread->title ?? '');
        $categoryName = localized_value((string)($category->name ?? __('messages.general')));
        $categoryColor = (string)($category->color ?? '#E0233F');
        $authorName = (string)($author->username ?? $thread->author_name ?? __('threads.anonymous_author'));
        $siteName = (string)config('app.name', 'Manux');
        $replyCount = (int)($thread->reply_count ?? $thread->replies_count ?? 0);
        $viewCount = (int)($thread->view_count ?? $thread->views_count ?? 0);

        $svg = $this->renderSvgCard($siteName, $title, $categoryName, $categoryColor, $authorName, $replyCount, $viewCount);

        return new Psr7Response(
            200,
            [
                'Content-Type' => 'image/svg+xml; charset=utf-8',
                'Cache-Control' => 'public, max-age=86400, s-maxage=604800, stale-while-revalidate=86400',
                'X-Content-Type-Options' => 'nosniff',
            ],
            $svg
        );
    }

    private function renderSvgCard(
        string $siteName,
        string $title,
        string $categoryName,
        string $categoryColor,
        string $authorName,
        int $replyCount,
        int $viewCount
    ): string {
        $safeSiteName = htmlspecialchars($siteName, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($this->truncateString($title, 80), ENT_QUOTES, 'UTF-8');
        $safeCategory = htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8');
        $safeCategoryColor = htmlspecialchars($categoryColor, ENT_QUOTES, 'UTF-8');
        $safeAuthor = htmlspecialchars($authorName, ENT_QUOTES, 'UTF-8');
        $safeReplies = htmlspecialchars((string)$replyCount, ENT_QUOTES, 'UTF-8');
        $safeViews = htmlspecialchars((string)$viewCount, ENT_QUOTES, 'UTF-8');

        $repliesLabel = htmlspecialchars(__('threads.replies'), ENT_QUOTES, 'UTF-8');
        $viewsLabel = htmlspecialchars(__('threads.views'), ENT_QUOTES, 'UTF-8');

        return <<<SVG
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 1200 630" width="1200" height="630">
  <defs>
    <linearGradient id="bg" x1="0%" y1="0%" x2="100%" y2="100%">
      <stop offset="0%" stop-color="#0f172a" />
      <stop offset="50%" stop-color="#1e293b" />
      <stop offset="100%" stop-color="#090d16" />
    </linearGradient>
    <linearGradient id="accentGlow" x1="0%" y1="0%" x2="100%" y2="0%">
      <stop offset="0%" stop-color="{$safeCategoryColor}" stop-opacity="0.8" />
      <stop offset="100%" stop-color="#3b82f6" stop-opacity="0.2" />
    </linearGradient>
  </defs>

  <rect width="1200" height="630" fill="url(#bg)" />
  <circle cx="1100" cy="100" r="300" fill="url(#accentGlow)" filter="blur(80px)" opacity="0.4" />
  <circle cx="100" cy="550" r="250" fill="{$safeCategoryColor}" filter="blur(90px)" opacity="0.2" />

  <rect x="40" y="40" width="1120" height="550" rx="24" fill="#ffffff" fill-opacity="0.03" stroke="#ffffff" stroke-opacity="0.1" stroke-width="2" />

  <g transform="translate(80, 100)">
    <rect width="160" height="38" rx="19" fill="{$safeCategoryColor}" fill-opacity="0.2" stroke="{$safeCategoryColor}" stroke-opacity="0.4" />
    <text x="80" y="24" fill="#ffffff" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="16" font-weight="600" text-anchor="middle">{$safeCategory}</text>
  </g>

  <g transform="translate(80, 110)">
    <text x="960" y="14" fill="#94a3b8" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="20" font-weight="700" text-anchor="end">{$safeSiteName}</text>
  </g>

  <g transform="translate(80, 240)">
    <text x="0" y="0" fill="#f8fafc" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="44" font-weight="800" letter-spacing="-0.02em">
      {$safeTitle}
    </text>
  </g>

  <g transform="translate(80, 480)">
    <circle cx="24" cy="24" r="24" fill="#334155" />
    <text x="24" y="32" fill="#ffffff" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="18" font-weight="700" text-anchor="middle">{$safeAuthor[0]}</text>
    <text x="64" y="31" fill="#e2e8f0" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="22" font-weight="600">{$safeAuthor}</text>
  </g>

  <g transform="translate(820, 490)">
    <text x="0" y="20" fill="#94a3b8" font-family="-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif" font-size="18" font-weight="500">
      <tspan font-weight="700" fill="#f1f5f9">{$safeReplies}</tspan> {$repliesLabel}
      <tspan dx="20" font-weight="700" fill="#f1f5f9">{$safeViews}</tspan> {$viewsLabel}
    </text>
  </g>
</svg>
SVG;
    }

    private function truncateString(string $str, int $limit): string
    {
        if (mb_strlen($str, 'UTF-8') <= $limit) {
            return $str;
        }

        return mb_substr($str, 0, $limit - 3, 'UTF-8') . '...';
    }

    private function findThread(int $id): ?Thread
    {
        if ($id <= 0) {
            return null;
        }

        if ($this->threads !== null) {
            $t = $this->threads->find($id);
            return $t instanceof Thread ? $t : null;
        }

        if (function_exists('app') && app()->has(ThreadRepositoryInterface::class)) {
            $t = app(ThreadRepositoryInterface::class)->find($id);
            return $t instanceof Thread ? $t : null;
        }

        return null;
    }

    private function findCategory(int $id): ?Category
    {
        if ($id <= 0) {
            return null;
        }

        if ($this->categories !== null) {
            $c = $this->categories->find($id);
            return $c instanceof Category ? $c : null;
        }

        if (function_exists('app') && app()->has(CategoryRepositoryInterface::class)) {
            $c = app(CategoryRepositoryInterface::class)->find($id);
            return $c instanceof Category ? $c : null;
        }

        return null;
    }

    private function findUser(int $id): ?User
    {
        if ($id <= 0) {
            return null;
        }

        if ($this->users !== null) {
            $u = $this->users->find($id);
            return $u instanceof User ? $u : null;
        }

        if (function_exists('app') && app()->has(UserRepositoryInterface::class)) {
            $u = app(UserRepositoryInterface::class)->find($id);
            return $u instanceof User ? $u : null;
        }

        return null;
    }
}
