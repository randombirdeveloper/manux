<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Services;

final class ContentNormalizer
{
    private array $homoglyphs = [
        'а' => 'a', 'А' => 'a', 'в' => 'b', 'В' => 'b', 'е' => 'e', 'Е' => 'e',
        'к' => 'k', 'К' => 'k', 'м' => 'm', 'М' => 'm', 'н' => 'h', 'Н' => 'h',
        'о' => 'o', 'О' => 'o', 'р' => 'p', 'Р' => 'p', 'с' => 'c', 'С' => 'c',
        'т' => 't', 'Т' => 't', 'у' => 'y', 'У' => 'y', 'х' => 'x', 'Х' => 'x',
        'і' => 'i', 'І' => 'i', 'ј' => 'j', 'Ј' => 'j', 'ѕ' => 's', 'Ѕ' => 's',
        'α' => 'a', 'β' => 'b', 'ε' => 'e', 'ι' => 'i', 'κ' => 'k', 'ο' => 'o',
        'ρ' => 'p', 'τ' => 't', 'υ' => 'u', 'χ' => 'x',
    ];

    private array $leetMap = [
        '0' => 'o',
        '1' => 'i',
        '!' => 'i',
        '|' => 'i',
        '3' => 'e',
        '4' => 'a',
        '@' => 'a',
        '5' => 's',
        '$' => 's',
        '7' => 't',
        '+' => 't',
        '8' => 'b',
        '9' => 'g',
    ];

    private array $turkishMap = [
        'ç' => 'c', 'Ç' => 'c',
        'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'I' => 'i',
        'İ' => 'i', 'i' => 'i',
        'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's',
        'ü' => 'u', 'Ü' => 'u',
    ];

    public function normalize(string $input): string
    {
        if ($input === '') {
            return '';
        }

        $text = $this->normalizeHomoglyphs($input);
        $text = $this->normalizeLeetSpeak($text);
        $text = $this->normalizeTurkish($text);
        $text = $this->stripSeparators($text);
        $text = $this->deduplicateChars($text);

        return mb_strtolower(trim($text), 'UTF-8');
    }

    public function normalizeHomoglyphs(string $text): string
    {
        return strtr($text, $this->homoglyphs);
    }

    public function normalizeLeetSpeak(string $text): string
    {
        return strtr($text, $this->leetMap);
    }

    public function normalizeTurkish(string $text): string
    {
        return strtr($text, $this->turkishMap);
    }

    public function stripSeparators(string $text): string
    {
        $cleaned = preg_replace('/[\x{200B}\x{200C}\x{200D}\x{FEFF}]/u', '', $text) ?? $text;

        $words = preg_split('/(\s+)/u', $cleaned, -1, PREG_SPLIT_DELIM_CAPTURE);
        if (!is_array($words)) {
            return $cleaned;
        }

        $processed = [];
        foreach ($words as $w) {
            if (preg_match('/^\s+$/u', $w)) {
                $processed[] = $w;
                continue;
            }

            if (preg_match('/[a-zA-Z0-9][-._*~^][a-zA-Z0-9]/u', $w)) {
                $processed[] = preg_replace('/(?<=[a-zA-Z0-9])[-._*~^]+(?=[a-zA-Z0-9])/u', '', $w) ?? $w;
            } else {
                $processed[] = $w;
            }
        }

        return implode('', $processed);
    }

    public function deduplicateChars(string $text): string
    {
        return (string)preg_replace('/(.)\1+/u', '$1', $text);
    }

    public function getWords(string $text): array
    {
        $normalized = $this->normalize($text);
        $words = preg_split('/[^\p{L}\p{N}]+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($words) ? $words : [];
    }
}
