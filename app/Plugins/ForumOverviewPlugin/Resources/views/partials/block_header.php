<?php

declare(strict_types=1);

$locale = $locale ?? (function_exists('current_locale') ? current_locale() : 'tr');
$blockEnum = \App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock::tryFrom($blockKey);
$iconClass = $blockEnum !== null ? $blockEnum->icon() : 'fa-list';
$labelKey = $blockEnum !== null ? $blockEnum->labelKey() : 'plugins.forum_overview.blocks.' . $blockKey;
?>
<div class="overview-block-header">
    <div class="overview-block-header__title">
        <?php if (!empty($settings->showIcons)): ?>
            <span class="overview-block-header__icon">
                <i class="fa-solid <?= $iconClass ?>"></i>
            </span>
        <?php endif; ?>
        <h3>
            <?= htmlspecialchars((string)__($labelKey, [], $locale)) ?>
        </h3>
    </div>
</div>
