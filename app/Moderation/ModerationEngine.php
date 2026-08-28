<?php

declare(strict_types=1);

namespace App\Moderation;

class ModerationEngine
{
    private array $bannedKeywords;
    private ProfanityFilter $profanityFilter;

    public function __construct(array $bannedKeywords = ['spam', 'casino', 'phishing', 'viagra'], ?ProfanityFilter $profanityFilter = null)
    {
        $this->bannedKeywords = $bannedKeywords;
        $this->profanityFilter = $profanityFilter ?? new ProfanityFilter();
    }

    public function inspectText(string $text): array
    {
        $flagged = false;
        $matches = [];

        foreach ($this->bannedKeywords as $word) {
            if (preg_match('/\b' . preg_quote($word, '/') . '\b/i', $text)) {
                $flagged = true;
                $matches[] = $word;
            }
        }

        if ($this->profanityFilter->containsProfanity($text)) {
            $flagged = true;
            $matches[] = 'profanity';
        }

        return [
            'is_flagged' => $flagged,
            'matches' => array_unique($matches),
            'action' => $flagged ? 'hold_for_moderation' : 'approve',
        ];
    }

    public function sanitizeText(string $text, string $replacement = '***'): string
    {
        $text = $this->profanityFilter->filter($text, 'en', $replacement);
        foreach ($this->bannedKeywords as $word) {
            $text = (string)preg_replace('/\b' . preg_quote($word, '/') . '\b/i', $replacement, $text);
        }
        return $text;
    }
}

