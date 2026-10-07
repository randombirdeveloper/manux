<?php

declare(strict_types=1);

namespace App\Search;

final class SemanticTextVectorizer
{
    public function embed(string $text, int $dimensions = 96): array
    {
        $dimensions = max(16, min($dimensions, 512));
        $vector = array_fill(0, $dimensions, 0.0);
        $normalized = mb_strtolower((string)preg_replace('/[^\p{L}\p{N}]+/u', ' ', trim($text)), 'UTF-8');
        $tokens = array_values(array_filter(explode(' ', $normalized)));
        foreach ($tokens as $position => $token) {
            foreach ([$token, mb_substr($token, 0, 4), ($tokens[$position - 1] ?? '') . ':' . $token] as $feature) {
                if ($feature === '' || $feature === ':' . $token) {
                    continue;
                }
                $hash = crc32($feature);
                $index = $hash % $dimensions;
                $vector[$index] += ($hash & 1) === 0 ? 1.0 : -1.0;
            }
        }
        $length = sqrt(array_sum(array_map(static fn (float $value): float => $value * $value, $vector)));
        return $length > 0.0 ? array_map(static fn (float $value): float => $value / $length, $vector) : $vector;
    }

    public function similarity(string $left, string $right): float
    {
        $a = $this->embed($left);
        $b = $this->embed($right);
        $score = 0.0;
        foreach ($a as $index => $value) {
            $score += $value * $b[$index];
        }
        return max(0.0, min(100.0, (($score + 1.0) / 2.0) * 100.0));
    }
}
