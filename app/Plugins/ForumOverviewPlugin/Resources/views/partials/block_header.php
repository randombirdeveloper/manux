<?php

declare(strict_types=1);

$blockEnum = \App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock::tryFrom($blockKey);
$iconClass = $blockEnum !== null ? $blockEnum->icon() : 'fa-list';
$labelKey = $blockEnum !== null ? $blockEnum->labelKey() : 'plugins.forum_overview.blocks.' . $blockKey;
?>
<div class="overview-block-header flex items-center justify-between gap-3 pb-3 mb-3 border-b border-white/5">
    <div class="flex items-center gap-2.5 min-w-0">
        <?php if (!empty($settings->showIcons)): ?>
            <span class="w-7 h-7 rounded-lg bg-brand-600/15 text-brand-400 flex items-center justify-center text-xs shrink-0 border border-brand-500/20">
                <i class="fa-solid <?= $iconClass ?>"></i>
            </span>
        <?php endif; ?>
        <h3 class="text-sm font-bold text-white tracking-wide truncate m-0">
            <?= htmlspecialchars(__($labelKey)) ?>
        </h3>
    </div>
</div>
