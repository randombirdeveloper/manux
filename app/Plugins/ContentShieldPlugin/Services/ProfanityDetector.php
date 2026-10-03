<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Services;

use App\Plugins\ContentShieldPlugin\Domain\ScanResult;
use App\Plugins\ContentShieldPlugin\Domain\ShieldCategory;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRepositoryInterface;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRule;

final class ProfanityDetector
{
    private ShieldRepositoryInterface $repository;
    private ContentNormalizer $normalizer;
    private WhitelistManager $whitelistManager;

    public function __construct(
        ShieldRepositoryInterface $repository,
        ContentNormalizer $normalizer,
        WhitelistManager $whitelistManager
    ) {
        $this->repository = $repository;
        $this->normalizer = $normalizer;
        $this->whitelistManager = $whitelistManager;
    }

    public function scan(string $content, string $tenantId = 'default'): ScanResult
    {
        $raw = trim($content);
        if ($raw === '') {
            return ScanResult::clean();
        }

        $normalized = $this->normalizer->normalize($raw);
        $rules = $this->repository->findActiveRules($tenantId);
        $categories = $this->repository->findCategories($tenantId);
        $catMap = [];
        foreach ($categories as $cat) {
            $catMap[$cat->id] = $cat;
        }

        $rawMatches = [];
        foreach ($rules as $rule) {
            $matched = $this->checkRuleMatch($rule, $raw, $normalized);
            if ($matched !== null) {
                $category = $catMap[$rule->categoryId] ?? null;
                $rawMatches[] = [
                    'rule' => $rule,
                    'matched_word' => $matched,
                    'category' => $category,
                    'severity' => $rule->severityOverride ?? ($category ? $category->severity : 5),
                ];
            }
        }

        $filteredMatches = $this->whitelistManager->filterFalsePositives($rawMatches, $raw, $tenantId);
        if (empty($filteredMatches)) {
            return ScanResult::clean($normalized);
        }

        $score = $this->calculateScore($filteredMatches);
        $matchedWords = [];
        $matchedRules = [];
        $matchedCategories = [];

        foreach ($filteredMatches as $m) {
            $word = (string)$m['matched_word'];
            if (!in_array($word, $matchedWords, true)) {
                $matchedWords[] = $word;
            }
            $matchedRules[] = $m['rule'];
            if ($m['category'] instanceof ShieldCategory && !isset($matchedCategories[$m['category']->id])) {
                $matchedCategories[$m['category']->id] = $m['category'];
            }
        }

        $action = $this->determineAction($score, array_values($matchedCategories));

        return new ScanResult(
            detected: true,
            score: $score,
            suggestedAction: $action,
            matchedWords: $matchedWords,
            normalizedText: $normalized,
            matches: $filteredMatches,
            categories: array_values($matchedCategories)
        );
    }

    public function quickCheck(string $content, string $tenantId = 'default'): bool
    {
        $result = $this->scan($content, $tenantId);
        return $result->detected;
    }

    private function checkRuleMatch(ShieldRule $rule, string $raw, string $normalized): ?string
    {
        $pattern = trim($rule->pattern);
        if ($pattern === '') {
            return null;
        }

        if ($rule->matchType === 'regex') {
            $delimiter = '/';
            $regex = str_starts_with($pattern, $delimiter) ? $pattern : $delimiter . $pattern . $delimiter . 'iu';
            if (@preg_match($regex, $raw, $m)) {
                return (string)($m[0] ?? $pattern);
            }
            if (@preg_match($regex, $normalized, $m)) {
                return (string)($m[0] ?? $pattern);
            }
            return null;
        }

        if ($rule->matchType === 'exact') {
            $needle = mb_strtolower($pattern, 'UTF-8');
            $haystack = mb_strtolower($raw, 'UTF-8');
            $boundaryPattern = '/(?<!\p{L}\p{N})' . preg_quote($needle, '/') . '(?!\p{L}\p{N})/iu';
            if (preg_match($boundaryPattern, $haystack)) {
                return $pattern;
            }
            return null;
        }

        $normPattern = $this->normalizer->normalize($pattern);
        $boundaryPattern = '/(?<!\p{L}\p{N})' . preg_quote($normPattern, '/') . '(?!\p{L}\p{N})/iu';
        if (preg_match($boundaryPattern, $normalized)) {
            return $pattern;
        }

        return null;
    }

    private function calculateScore(array $matches): int
    {
        $totalSeverity = 0;
        foreach ($matches as $m) {
            $totalSeverity += (int)($m['severity'] ?? 5);
        }

        return (int)min(100, max(10, $totalSeverity * 10));
    }

    private function determineAction(int $score, array $categories): string
    {
        foreach ($categories as $cat) {
            if ($cat instanceof ShieldCategory && $cat->defaultAction === 'reject' && $score >= 80) {
                return 'reject';
            }
            if ($cat instanceof ShieldCategory && $cat->defaultAction === 'auto_flag' && $score >= 60) {
                return 'auto_flag';
            }
        }

        if ($score >= 80) {
            return 'auto_flag';
        }

        if ($score >= 40) {
            return 'blur_mask';
        }

        return 'warning_card';
    }
}
