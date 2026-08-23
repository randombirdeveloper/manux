<?php

declare(strict_types=1);

namespace App\Moderation;

class ModerationEngine
{
    private array $bannedKeywords;

    public function __construct(array $bannedKeywords = ['spam', 'casino', 'phishing', 'viagra'])
    {
        $this->bannedKeywords = $bannedKeywords;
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

        return [
            'is_flagged' => $flagged,
            'matches' => array_unique($matches),
            'action' => $flagged ? 'hold_for_moderation' : 'approve',
        ];
    }

    public function sanitizeText(string $text, string $replacement = '***'): string
    {
        foreach ($this->bannedKeywords as $word) {
            $text = preg_replace('/\b' . preg_quote($word, '/') . '\b/i', $replacement, $text);
        }
        return $text;
    }
}
