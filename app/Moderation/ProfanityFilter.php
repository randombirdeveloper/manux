<?php

declare(strict_types=1);

namespace App\Moderation;

class ProfanityFilter
{
    private array $words = [];

    public function __construct(?array $customWords = null)
    {
        $baseDir = \App\Core\Path::app('Modules/Moderation/Resources/dictionaries');
        $locales = supported_locales();
        foreach ($locales as $loc) {
            $file = "{$baseDir}/{$loc}/profanity.php";
            $this->words[$loc] = (array)\App\Core\ConfigLoader::loadFile($file);
        }

        if (empty($this->words['en'])) {
            $this->words['en'] = ['fuck', 'shit', 'bitch', 'asshole', 'scam'];
        }
        if (empty($this->words['tr'])) {
            $this->words['tr'] = ['küfür', 'hakaret', 'dolandırıcı', 'sahtekar'];
        }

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

