<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Application\Services;

use App\Plugins\BlogPlugin\Domain\Repositories\BlogPostRepositoryInterface;
use App\Plugins\BlogPlugin\Domain\Repositories\BlogSlugHistoryRepositoryInterface;

class BlogSlugService
{
    public function __construct(
        private readonly BlogPostRepositoryInterface $postRepo,
        private readonly BlogSlugHistoryRepositoryInterface $slugHistoryRepo
    ) {
    }

    public function generateUniqueSlug(string $title, ?int $ignorePostId = null, string $tenantId = 'default'): string
    {
        $base = $this->slugify($title);
        if ($base === '') {
            $base = 'yazi-' . bin2hex(random_bytes(3));
        }

        $slug = $base;
        $counter = 1;

        while (true) {
            $existing = $this->postRepo->findBySlug($slug, $tenantId);
            if ($existing === null || ($ignorePostId !== null && $existing->getId() === $ignorePostId)) {
                break;
            }

            $counter++;
            $slug = "{$base}-{$counter}";
        }

        return $slug;
    }

    public function slugify(string $text): string
    {
        $turkish = ['ı', 'ğ', 'ü', 'ş', 'ö', 'ç', 'İ', 'Ğ', 'Ü', 'Ş', 'Ö', 'Ç'];
        $english = ['i', 'g', 'u', 's', 'o', 'c', 'i', 'g', 'u', 's', 'o', 'c'];
        $text = str_replace($turkish, $english, $text);

        $text = mb_strtolower($text, 'UTF-8');
        $text = (string)preg_replace('/[^a-z0-9]+/i', '-', $text);
        $text = (string)preg_replace('/-+/', '-', $text);

        return trim($text, '-');
    }

    public function findRedirect(string $tenantId, string $slug, string $entityType = 'post'): ?string
    {
        $history = $this->slugHistoryRepo->findRedirect($tenantId, $slug, $entityType);
        if ($history !== null) {
            return $history->getNewSlug();
        }

        return null;
    }
}
