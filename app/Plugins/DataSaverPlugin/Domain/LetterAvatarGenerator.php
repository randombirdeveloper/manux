<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin\Domain;

final class LetterAvatarGenerator
{
    private const PALETTE = [
        '#4F46E5',
        '#059669',
        '#D97706',
        '#DC2626',
        '#7C3AED',
        '#0891B2',
        '#DB2777',
        '#2563EB',
        '#0D9488',
        '#EA580C',
        '#4338CA',
        '#047857',
        '#B45309',
        '#B91C1C',
        '#6D28D9',
        '#0E7490',
    ];

    public function extractInitials(string $name): string
    {
        $clean = trim($name);
        if ($clean === '') {
            return '?';
        }

        $clean = str_replace(['i', 'ı', 'ç', 'ğ', 'ö', 'ş', 'ü'], ['İ', 'I', 'Ç', 'Ğ', 'Ö', 'Ş', 'Ü'], $clean);
        $clean = mb_strtoupper($clean, 'UTF-8');

        $words = preg_split('/\s+/u', $clean);
        if ($words === false || count($words) === 0 || empty($words[0])) {
            return '?';
        }

        if (count($words) === 1) {
            return mb_substr($words[0], 0, 1, 'UTF-8');
        }

        $first = mb_substr($words[0], 0, 1, 'UTF-8');
        $last = mb_substr(end($words), 0, 1, 'UTF-8');

        return $first . $last;
    }

    public function getColorForName(string $name): string
    {
        $clean = trim($name);
        if ($clean === '') {
            return self::PALETTE[0];
        }

        $hash = crc32(mb_strtolower($clean, 'UTF-8'));
        $index = abs($hash) % count(self::PALETTE);

        return self::PALETTE[$index];
    }

    public function generateSvg(string $name, int $size = 48): string
    {
        $initials = htmlspecialchars($this->extractInitials($name), ENT_QUOTES, 'UTF-8');
        $bgColor = $this->getColorForName($name);
        $fontSize = (int)round($size * 0.42);

        return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $size . '" height="' . $size . '" viewBox="0 0 ' . $size . ' ' . $size . '">' .
            '<rect width="100%" height="100%" fill="' . $bgColor . '"/>' .
            '<text x="50%" y="54%" dominant-baseline="middle" text-anchor="middle" fill="#ffffff" font-family="system-ui, -apple-system, sans-serif" font-weight="700" font-size="' . $fontSize . 'px">' .
            $initials .
            '</text></svg>';
    }

    public function generateHtml(string $name, int $size = 40, string $extraClass = ''): string
    {
        $initials = htmlspecialchars($this->extractInitials($name), ENT_QUOTES, 'UTF-8');
        $bgColor = $this->getColorForName($name);
        $classAttr = htmlspecialchars(trim('letter-avatar-badge ' . $extraClass), ENT_QUOTES, 'UTF-8');

        return '<div class="' . $classAttr . '" style="width:' . $size . 'px;height:' . $size . 'px;min-width:' . $size . 'px;min-height:' . $size . 'px;border-radius:9999px;background-color:' . $bgColor . ';color:#ffffff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:' . (int)round($size * 0.42) . 'px;user-select:none;" aria-hidden="true">' .
            $initials .
            '</div>';
    }
}
