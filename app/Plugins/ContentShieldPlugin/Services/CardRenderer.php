<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Services;

use App\Core\FileLoader;
use App\Plugins\ContentShieldPlugin\Domain\ScanResult;
use App\Plugins\ContentShieldPlugin\Domain\ShieldCategory;

final class CardRenderer
{
    public function render(string $content, ScanResult $result, string $uniqueId = ''): string
    {
        if (!$result->detected) {
            return $content;
        }

        $id = $uniqueId !== '' ? $uniqueId : 'shield-' . bin2hex(random_bytes(4));
        $targetBodyId = 'shield-body-' . $id;

        if ($result->suggestedAction === 'warning_card') {
            $cardHtml = $this->renderWarningCard($result, $targetBodyId, false);
            return $cardHtml . "\n" . $content;
        }

        $cardHtml = $this->renderWarningCard($result, $targetBodyId, true);
        $blurredBody = $this->renderBlurMask($content, $targetBodyId);
        return $cardHtml . "\n" . $blurredBody;
    }

    public function renderWarningCard(ScanResult $result, string $targetBodyId, bool $withToggle = true): string
    {
        $primaryCat = !empty($result->categories[0]) && $result->categories[0] instanceof ShieldCategory
            ? $result->categories[0]
            : null;

        $badgeColor = $primaryCat ? $primaryCat->badgeColor : 'rose';
        $categoryName = $primaryCat ? $primaryCat->name : (string)__('content_shield.warning_profanity');

        return trim(FileLoader::capture('plugin.content_shield.cards/warning_card', [
            'badgeColor' => $badgeColor,
            'categoryName' => $categoryName,
            'targetBodyId' => $targetBodyId,
            'withToggle' => $withToggle,
        ]));
    }

    public function renderBlurMask(string $content, string $targetBodyId): string
    {
        return trim(FileLoader::capture('plugin.content_shield.cards/blurred_content', [
            'targetBodyId' => $targetBodyId,
            'content' => $content,
        ]));
    }

    public function renderInlineMask(string $content, array $matchedWords): string
    {
        $masked = $content;
        foreach ($matchedWords as $word) {
            $len = mb_strlen($word, 'UTF-8');
            if ($len <= 2) {
                $replacement = str_repeat('*', $len);
            } else {
                $first = mb_substr($word, 0, 1, 'UTF-8');
                $replacement = $first . str_repeat('*', $len - 1);
            }
            $pattern = '/(?<!\p{L}\p{N})' . preg_quote($word, '/') . '(?!\p{L}\p{N})/iu';
            $masked = (string)preg_replace($pattern, $replacement, $masked);
        }

        return $masked;
    }
}
