<?php

declare(strict_types=1);

namespace App\Plugins\AiAssistantPlugin\Services;

final class LocalHeuristicAiProvider implements AiProviderInterface
{
    private const array STOP_WORDS = [
        'the', 'and', 'for', 'that', 'this', 'with', 'from', 'have', 'are', 'was', 'were', 'will', 'would', 'could', 'should', 'about', 'into', 'your', 'what', 'when', 'where', 'which', 'there', 'their',
        'bir', 'için', 'ile', 'olan', 'olarak', 'daha', 'çok', 'gibi', 'kadar', 'sonra', 'önce', 'ancak', 'fakat', 'veya', 'hem', 'bu', 'şu', 'o', 'de', 'da', 'ki', 'mi', 'mı',
        'der', 'die', 'das', 'und', 'in', 'den', 'von', 'zu', 'mit', 'sich', 'auf', 'für', 'ist', 'im', 'dem', 'nicht', 'ein', 'eine', 'als', 'auch', 'es', 'an', 'werden',
    ];

    private int $maxSentences;

    public function __construct(array $config = [])
    {
        $this->maxSentences = max(1, min(6, (int)($config['max_sentences'] ?? 3)));
    }

    public function summarize(string $content): string
    {
        $clean = trim(strip_tags($content));
        $clean = (string)preg_replace('/\s+/', ' ', $clean);
        if ($clean === '') {
            return '';
        }

        $sentences = preg_split('/(?<=[.!?])\s+/u', $clean) ?: [];
        $sentences = array_values(array_filter(array_map('trim', $sentences), static fn (string $s): bool => mb_strlen($s) >= 12));

        if (count($sentences) <= $this->maxSentences) {
            return $clean;
        }

        $wordFrequencies = $this->calculateWordFrequencies($clean);
        $scored = [];

        foreach ($sentences as $index => $sentence) {
            $words = $this->tokenize($sentence);
            if ($words === []) {
                continue;
            }

            $score = 0.0;
            foreach ($words as $word) {
                $score += $wordFrequencies[$word] ?? 0.0;
            }

            $normalizedScore = $score / max(1.0, sqrt(count($words)));
            if ($index === 0) {
                $normalizedScore *= 1.35;
            } elseif ($index === 1) {
                $normalizedScore *= 1.15;
            }

            $scored[$index] = $normalizedScore;
        }

        arsort($scored);
        $topIndices = array_slice(array_keys($scored), 0, $this->maxSentences);
        sort($topIndices);

        $selected = [];
        foreach ($topIndices as $idx) {
            $selected[] = $sentences[$idx];
        }

        return implode(' ', $selected);
    }

    public function suggestTags(string $content, array $availableTags): array
    {
        $clean = mb_strtolower(trim(strip_tags($content)));
        if ($clean === '') {
            return [];
        }

        $frequencies = $this->calculateWordFrequencies($clean);
        $matched = [];

        foreach ($availableTags as $tag) {
            $tagName = '';
            $tagSlug = '';
            if (is_string($tag)) {
                $tagName = trim($tag);
                $tagSlug = mb_strtolower($tagName);
            } elseif (is_array($tag)) {
                $tagName = trim((string)($tag['name'] ?? ($tag['slug'] ?? '')));
                $tagSlug = mb_strtolower(trim((string)($tag['slug'] ?? $tagName)));
            } elseif (is_object($tag)) {
                $tagName = trim((string)($tag->name ?? ($tag->slug ?? '')));
                $tagSlug = mb_strtolower(trim((string)($tag->slug ?? $tagName)));
            }

            if ($tagName === '') {
                continue;
            }

            $normalizedTag = mb_strtolower($tagName);
            $score = 0.0;
            if (str_contains($clean, $normalizedTag)) {
                $score += 3.0;
            }
            if ($tagSlug !== '' && str_contains($clean, str_replace('-', ' ', $tagSlug))) {
                $score += 2.0;
            }
            if (isset($frequencies[$normalizedTag])) {
                $score += $frequencies[$normalizedTag];
            }

            if ($score > 0.0) {
                $matched[$tagName] = $score;
            }
        }

        arsort($matched);
        return array_slice(array_keys($matched), 0, 5);
    }

    private function calculateWordFrequencies(string $text): array
    {
        $words = $this->tokenize($text);
        if ($words === []) {
            return [];
        }

        $counts = [];
        foreach ($words as $word) {
            $counts[$word] = ($counts[$word] ?? 0) + 1;
        }

        $maxCount = max($counts);
        $frequencies = [];
        foreach ($counts as $word => $count) {
            $frequencies[$word] = $count / $maxCount;
        }

        return $frequencies;
    }

    private function tokenize(string $text): array
    {
        $lower = mb_strtolower($text);
        $rawWords = preg_split('/[^\p{L}\p{N}]+/u', $lower) ?: [];
        $filtered = [];

        foreach ($rawWords as $word) {
            if (mb_strlen($word) < 3 || in_array($word, self::STOP_WORDS, true)) {
                continue;
            }
            $filtered[] = $word;
        }

        return $filtered;
    }
}
