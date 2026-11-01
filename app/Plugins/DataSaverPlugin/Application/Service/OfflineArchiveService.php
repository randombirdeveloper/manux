<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin\Application\Service;

use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Plugins\DataSaverPlugin\Domain\LetterAvatarGenerator;

final class OfflineArchiveService
{
    public const MAX_PAGES_PER_ARCHIVE = 50;
    public const MAX_ARCHIVE_BYTES = 20971520;
    public const PER_PAGE_LIMIT = 20;

    public function __construct(
        private readonly ?ThreadRepositoryInterface $threadRepo = null,
        private readonly ?PostRepositoryInterface $postRepo = null,
        private readonly ?LetterAvatarGenerator $letterAvatarGenerator = null
    ) {
    }

    private function getThreadRepo(): ThreadRepositoryInterface
    {
        return $this->threadRepo ?? (function_exists('app') && app()->has(ThreadRepositoryInterface::class)
            ? app(ThreadRepositoryInterface::class)
            : new \App\Infrastructure\Persistence\EntityManagerThreadRepository(function_exists('app') && app()->has(\App\Application\Contracts\EntityStoreInterface::class) ? app(\App\Application\Contracts\EntityStoreInterface::class) : null));
    }

    private function getPostRepo(): PostRepositoryInterface
    {
        return $this->postRepo ?? (function_exists('app') && app()->has(PostRepositoryInterface::class)
            ? app(PostRepositoryInterface::class)
            : new \App\Infrastructure\Persistence\EntityManagerPostRepository(function_exists('app') && app()->has(\App\Application\Contracts\EntityStoreInterface::class) ? app(\App\Application\Contracts\EntityStoreInterface::class) : new \App\Infrastructure\Persistence\NullEntityStore()));
    }

    private function getAvatarGenerator(): LetterAvatarGenerator
    {
        return $this->letterAvatarGenerator ?? new LetterAvatarGenerator();
    }

    public function exportThreadPage(int $threadId, int $page = 1, string $tenantId = 'default'): array
    {
        if ($threadId <= 0) {
            throw new NotFoundException((string)__('messages.thread_not_found'));
        }

        $thread = $this->getThreadRepo()->find($threadId);
        if (!$thread instanceof Thread || $thread->deleted_at !== null) {
            throw new NotFoundException((string)__('messages.thread_not_found'));
        }

        if (!empty($thread->is_private)) {
            throw new ForbiddenException((string)__('auth.forbidden'));
        }

        $page = max(1, $page);
        $offset = ($page - 1) * self::PER_PAGE_LIMIT;

        $posts = $this->getPostRepo()->findByThread($threadId, self::PER_PAGE_LIMIT, $offset);
        $totalPosts = $this->getPostRepo()->count(['thread_id' => $threadId, 'deleted_at' => null]);
        $totalPages = max(1, (int)ceil($totalPosts / self::PER_PAGE_LIMIT));

        $avatarGen = $this->getAvatarGenerator();
        $formattedPosts = [];

        foreach ($posts as $post) {
            if (!$post instanceof Post || $post->deleted_at !== null) {
                continue;
            }

            $rawContent = $post->content;
            $extractedImages = $this->extractImages($rawContent);
            $cleanContent = $this->sanitizeText($rawContent);

            $author = (string)($post->author_name ?? ($thread->author_name ?? 'Anonim'));

            $formattedPosts[] = [
                'id' => (int)$post->id,
                'author' => [
                    'username' => $author,
                    'initials' => $avatarGen->extractInitials($author),
                    'color' => $avatarGen->getColorForName($author),
                ],
                'created_at' => (string)$post->created_at,
                'content_text' => $cleanContent,
                'images' => $extractedImages,
            ];
        }

        $archiveData = [
            'version' => 2,
            'thread' => [
                'id' => (int)$thread->id,
                'title' => (string)$thread->title,
                'slug' => (string)$thread->slug,
                'created_at' => (string)$thread->created_at,
            ],
            'page' => $page,
            'total_pages' => $totalPages,
            'posts' => $formattedPosts,
            'exported_at' => date('c'),
        ];

        $encoded = (string)json_encode($archiveData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $archiveData['byte_size'] = strlen($encoded);

        return $archiveData;
    }

    public function extractImages(string $html): array
    {
        $images = [];
        if (trim($html) === '') {
            return $images;
        }

        if (preg_match_all('/<img\s+[^>]*src=["\']([^"\']+)["\'][^>]*>/i', $html, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $src = $match[1];
                $alt = '';
                if (preg_match('/alt=["\']([^"\']*)["\']/i', $match[0], $altMatch)) {
                    $alt = $altMatch[1];
                }
                $images[] = [
                    'src' => htmlspecialchars($src, ENT_QUOTES, 'UTF-8'),
                    'alt' => htmlspecialchars($alt, ENT_QUOTES, 'UTF-8'),
                ];
            }
        }

        return $images;
    }

    public function sanitizeText(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        $cleaned = preg_replace('/<(script|style|iframe|form|input|button|svg|object|embed)[^>]*>.*?<\/\\1>/is', '', $html);
        $cleaned = preg_replace('/<img[^>]*>/i', '', (string)$cleaned);
        $cleaned = preg_replace('/<(br|p|div|h[1-6]|li)\b[^>]*>/i', "\n", (string)$cleaned);
        $cleaned = strip_tags((string)$cleaned, '<b><strong><i><em><code><pre><blockquote><a>');
        $cleaned = preg_replace("/\n{3,}/", "\n\n", (string)$cleaned);

        return trim((string)$cleaned);
    }
}
