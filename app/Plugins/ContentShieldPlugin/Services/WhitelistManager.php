<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Services;

use App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface;

final class WhitelistManager
{
    private ShieldRepositoryInterface $repository;
    private array $cachedWhitelist = [];
    private array $defaultSafeWords = [
        'siklet', 'agir siklet', 'hafif siklet',
        'analiz', 'veri analizi', 'psikanaliz',
        'itfaiye', 'itfaiyeci',
        'belgesel', 'belge', 'belgeli',
        'klasik', 'klasikler',
        'sıkıntı', 'sikinti', 'sikintili',
        'müsteşar', 'mustesar',
        'piskopos',
    ];

    public function __construct(ShieldRepositoryInterface $repository)
    {
        $this->repository = $repository;
    }

    public function isWhitelisted(string $word, string $tenantId = 'default'): bool
    {
        $normalized = mb_strtolower(trim($word), 'UTF-8');
        if (in_array($normalized, $this->defaultSafeWords, true)) {
            return true;
        }

        $list = $this->getWhitelist($tenantId);
        return in_array($normalized, $list, true);
    }

    public function getWhitelist(string $tenantId = 'default'): array
    {
        if (isset($this->cachedWhitelist[$tenantId])) {
            return $this->cachedWhitelist[$tenantId];
        }

        $entries = $this->repository->findWhitelist($tenantId);
        $words = $this->defaultSafeWords;

        foreach ($entries as $entry) {
            $w = mb_strtolower(trim($entry->word), 'UTF-8');
            if ($w !== '' && !in_array($w, $words, true)) {
                $words[] = $w;
            }
        }

        $this->cachedWhitelist[$tenantId] = $words;
        return $words;
    }

    public function filterFalsePositives(array $matches, string $originalText, string $tenantId = 'default'): array
    {
        if (empty($matches)) {
            return [];
        }

        $whitelist = $this->getWhitelist($tenantId);
        $normalizedOriginal = mb_strtolower($originalText, 'UTF-8');

        $filtered = [];
        foreach ($matches as $match) {
            $matchedWord = mb_strtolower((string)($match['matched_word'] ?? ''), 'UTF-8');
            if ($matchedWord === '') {
                continue;
            }

            $isSafe = false;
            foreach ($whitelist as $safeWord) {
                if (str_contains($safeWord, $matchedWord) && str_contains($normalizedOriginal, $safeWord)) {
                    $isSafe = true;
                    break;
                }
            }

            if (!$isSafe) {
                $filtered[] = $match;
            }
        }

        return $filtered;
    }

    public function clearCache(string $tenantId = 'default'): void
    {
        unset($this->cachedWhitelist[$tenantId]);
    }
}
