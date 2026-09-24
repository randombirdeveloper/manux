<?php

declare(strict_types=1);

namespace App\Services;

use App\Modules\Forum\Domain\Repository\CategorySlugAliasRepositoryInterface;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseCategorySlugAliasRepository;

class CategorySlugService
{
    private const TURKISH_MAP = [
        'ç' => 'c', 'Ç' => 'c',
        'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'I' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's',
        'ü' => 'u', 'Ü' => 'u',
    ];

    private CategorySlugAliasRepositoryInterface $aliasRepository;

    public function __construct(?CategorySlugAliasRepositoryInterface $aliasRepository = null)
    {
        $this->aliasRepository = $aliasRepository ?? (function_exists('app') && app()->has(CategorySlugAliasRepositoryInterface::class)
            ? app(CategorySlugAliasRepositoryInterface::class)
            : new DatabaseCategorySlugAliasRepository());
    }

    public static function slugify(string $name): string
    {
        $text = strtr($name, self::TURKISH_MAP);
        $text = mb_strtolower($text, 'UTF-8');
        $text = (string)preg_replace('/[^a-z0-9]+/i', '-', $text);
        $text = (string)preg_replace('/-+/', '-', $text);
        $text = trim($text, '-');

        if (mb_strlen($text, 'UTF-8') > 200) {
            $text = mb_substr($text, 0, 200, 'UTF-8');
            $text = rtrim($text, '-');
        }

        if ($text === '') {
            $text = 'category';
        }

        return $text;
    }

    public function generateUniqueSlug(string $name, ?int $categoryId = null): string
    {
        $baseSlug = self::slugify($name);

        if (!$this->aliasRepository->isSlugTaken($baseSlug, $categoryId)) {
            return $baseSlug;
        }

        if ($categoryId !== null && $categoryId > 0) {
            $candidate = "{$baseSlug}-{$categoryId}";
            if (!$this->aliasRepository->isSlugTaken($candidate, $categoryId)) {
                return $candidate;
            }
        }

        $counter = 2;
        while ($counter < 1000) {
            $candidate = "{$baseSlug}-{$counter}";
            if (!$this->aliasRepository->isSlugTaken($candidate, $categoryId)) {
                return $candidate;
            }
            $counter++;
        }

        return "{$baseSlug}-" . bin2hex(random_bytes(4));
    }
}
