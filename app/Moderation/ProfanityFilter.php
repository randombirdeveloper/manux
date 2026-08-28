<?php

declare(strict_types=1);

namespace App\Moderation;

class ProfanityFilter
{
    private array $words = [
        'en' => ['fuck', 'shit', 'bitch', 'asshole', 'scam'],
        'tr' => ['küfür', 'hakaret', 'dolandırıcı', 'sahtekar'],
    ];

    public function __construct(?array $customWords = null)
    {
        if ($customWords !== null) {
            $this->words['custom'] = $customWords;
        }
    }

    public function filter(string $text, string $locale = 'en', string $mask = '***'): string
    {
        $dictionary = array_merge(
            $this->words['en'],
            $this->words['tr'] ?? [],
            $this->words['custom'] ?? []
        );

        foreach ($dictionary as $badWord) {
            $pattern = '/' . preg_quote($badWord, '/') . '/i';
            $text = (string)preg_replace($pattern, $mask, $text);
        }

        return $text;
    }

    public function containsProfanity(string $text): bool
    {
        $dictionary = array_merge(
            $this->words['en'],
            $this->words['tr'] ?? [],
            $this->words['custom'] ?? []
        );

        foreach ($dictionary as $badWord) {
            if (stripos($text, $badWord) !== false) {
                return true;
            }
        }

        return false;
    }
}

