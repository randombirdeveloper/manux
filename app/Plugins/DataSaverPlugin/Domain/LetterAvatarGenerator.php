<?php

declare(strict_types=1);

namespace App\Plugins\DataSaverPlugin\Domain;

use App\View\AvatarIdentityResolver;

final class LetterAvatarGenerator
{
    private const PALETTE = [
        '#f43f5e',
        '#38bdf8',
        '#c084fc',
        '#34d399',
        '#fbbf24',
        '#818cf8',
        '#2dd4bf',
        '#f472b6',
    ];

    public function extractInitials(string $name): string
    {
        return AvatarIdentityResolver::resolveInitials($name);
    }

    public function getColorForName(string $name): string
    {
        $index = AvatarIdentityResolver::resolvePaletteIndex($name);
        return self::PALETTE[$index - 1] ?? self::PALETTE[0];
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
        $radius = (int)round($size / 4);
        $classAttr = htmlspecialchars(trim('letter-avatar-badge ' . $extraClass), ENT_QUOTES, 'UTF-8');

        return '<div class="' . $classAttr . '" style="width:' . $size . 'px;height:' . $size . 'px;min-width:' . $size . 'px;min-height:' . $size . 'px;border-radius:' . $radius . 'px;background-color:' . $bgColor . ';color:#ffffff;display:inline-flex;align-items:center;justify-content:center;font-weight:700;font-size:' . (int)round($size * 0.42) . 'px;user-select:none;" aria-hidden="true">' .
            $initials .
            '</div>';
    }
}
