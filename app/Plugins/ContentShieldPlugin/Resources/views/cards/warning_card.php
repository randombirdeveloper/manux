<?php

declare(strict_types=1);

$badgeColor = $badgeColor ?? 'rose';
$categoryName = $categoryName ?? (string)__('content_shield.warning_profanity');
$targetBodyId = $targetBodyId ?? '';
$withToggle = !empty($withToggle);
$title = (string)__('content_shield.warning_title');
$desc = (string)__('content_shield.community_violation');
$showText = (string)__('content_shield.show_content_btn');
$hideText = (string)__('content_shield.hide_content_btn');
?>
<div class="content-shield-card content-shield-card--<?= sanitize($badgeColor) ?>" data-shield-card-id="<?= sanitize($targetBodyId) ?>">
    <div class="content-shield-card__header">
        <div class="content-shield-card__meta">
            <i class="fa-solid fa-triangle-exclamation content-shield-card__icon"></i>
            <span class="content-shield-card__title"><?= sanitize($title) ?></span>
            <span class="content-shield-badge content-shield-badge--<?= sanitize($badgeColor) ?>"><?= sanitize($categoryName) ?></span>
        </div>
        <?php if ($withToggle): ?>
            <button type="button" class="btn-toggle-shield-content" data-target="<?= sanitize($targetBodyId) ?>" data-show-text="<?= sanitize($showText) ?>" data-hide-text="<?= sanitize($hideText) ?>">
                <i class="fa-solid fa-eye mr-1"></i>
                <span><?= sanitize($showText) ?></span>
            </button>
        <?php endif; ?>
    </div>
    <p class="content-shield-card__desc"><?= sanitize($desc) ?></p>
</div>
