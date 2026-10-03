<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Domain;

final class ScanResult
{
    public function __construct(
        public bool $detected = false,
        public int $score = 0,
        public string $suggestedAction = 'none',
        public array $matchedWords = [],
        public string $normalizedText = '',
        public array $matches = [],
        public array $categories = []
    ) {
    }

    public static function clean(string $text = ''): self
    {
        return new self(
            detected: false,
            score: 0,
            suggestedAction: 'none',
            matchedWords: [],
            normalizedText: $text,
            matches: [],
            categories: []
        );
    }

    public function toArray(): array
    {
        return [
            'detected' => $this->detected,
            'score' => $this->score,
            'suggested_action' => $this->suggestedAction,
            'matched_words' => $this->matchedWords,
            'normalized_text' => $this->normalizedText,
            'matches' => $this->matches,
            'categories' => $this->categories,
        ];
    }
}
