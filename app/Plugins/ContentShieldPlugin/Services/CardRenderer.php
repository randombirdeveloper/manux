<?php

declare(strict_types=1);

namespace App\Plugins\ContentShieldPlugin\Services;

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

        if ($result->suggestedAction === 'blur_mask') {
            $cardHtml = $this->renderWarningCard($result, $targetBodyId, true);
            $blurredBody = $this->renderBlurMask($content, $targetBodyId);
            return $cardHtml . "\n" . $blurredBody;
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

        $title = (string)__('content_shield.warning_title');
        $desc = (string)__('content_shield.community_violation');
        $showText = (string)__('content_shield.show_content_btn');
        $hideText = (string)__('content_shield.hide_content_btn');

        $toggleBtnHtml = '';
        if ($withToggle) {
            $toggleBtnHtml = sprintf(
                '<button type="button" class="btn-toggle-shield-content" data-target="%s" data-show-text="%s" data-hide-text="%s"><i class="fa-solid fa-eye mr-1"></i><span>%s</span></button>',
                htmlspecialchars($targetBodyId, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($showText, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($hideText, ENT_QUOTES, 'UTF-8'),
                htmlspecialchars($showText, ENT_QUOTES, 'UTF-8')
            );
        }

        return sprintf(
            '<div class="content-shield-card content-shield-card--%s" data-shield-card-id="%s">' .
                '<div class="content-shield-card__header">' .
                    '<div class="content-shield-card__meta">' .
                        '<i class="fa-solid fa-triangle-exclamation content-shield-card__icon"></i>' .
                        '<span class="content-shield-card__title">%s</span>' .
                        '<span class="content-shield-badge content-shield-badge--%s">%s</span>' .
                    '</div>' .
                    '%s' .
                '</div>' .
                '<p class="content-shield-card__desc">%s</p>' .
            '</div>',
            htmlspecialchars($badgeColor, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($targetBodyId, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($title, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($badgeColor, ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8'),
            $toggleBtnHtml,
            htmlspecialchars($desc, ENT_QUOTES, 'UTF-8')
        );
    }

    public function renderBlurMask(string $content, string $targetBodyId): string
    {
        return sprintf(
            '<div id="%s" class="content-shield-masked content-shield-masked--hidden">%s</div>',
            htmlspecialchars($targetBodyId, ENT_QUOTES, 'UTF-8'),
            $content
        );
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
