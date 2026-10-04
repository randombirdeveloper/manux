<?php

declare(strict_types=1);

?>
<section id="threadPreviewPanel" class="thread-composer__preview hidden" aria-hidden="true" aria-label="<?= sanitize((string)__('threads.preview_panel_label')) ?>">
    <div class="thread-composer__preview-header">
        <div class="thread-composer__preview-badge">
            <i class="fa-solid fa-eye" aria-hidden="true"></i>
            <span><?= sanitize((string)__('threads.preview_panel_label')) ?></span>
        </div>
        <div class="flex items-center gap-2 flex-wrap">
            <span id="previewPrefixBadge" class="hidden badge badge--primary text-xs">
                <i class="fa-solid fa-tag mr-1" aria-hidden="true"></i><span id="previewPrefixText"><?= sanitize((string)__('threads.no_prefix')) ?></span>
            </span>
            <span id="previewCategoryBadge" class="badge badge--neutral text-xs">
                <i class="fa-solid fa-folder mr-1 text-warning" aria-hidden="true"></i><span id="previewCategoryText"><?= sanitize((string)__('messages.default_category')) ?></span>
            </span>
            <span id="previewPinnedBadge" class="<?= $valPinned ? '' : 'hidden' ?> badge badge--primary text-xs">
                <i class="fa-solid fa-thumbtack mr-1" aria-hidden="true"></i><?= sanitize((string)__('messages.pinned')) ?>
            </span>
            <span id="previewLockedBadge" class="<?= $valLocked ? '' : 'hidden' ?> badge badge--warning text-xs">
                <i class="fa-solid fa-lock mr-1" aria-hidden="true"></i><?= sanitize((string)__('theme.thread.locked')) ?>
            </span>
            <span id="previewAdultBadge" class="<?= $valAdult ? '' : 'hidden' ?> badge badge--danger text-xs font-bold text-rose-500 bg-rose-500/10 border border-rose-500/20">
                +18
            </span>
        </div>
    </div>

    <h2 id="previewTitle" class="thread-composer__preview-title">
        <?= sanitize($valTitle !== '' ? $valTitle : '...') ?>
    </h2>

    <div class="thread-composer__preview-meta">
        <div class="thread-composer__preview-avatar">
            <?= sanitize($authorInitials) ?>
        </div>
        <div>
            <span class="thread-composer__preview-author"><?= sanitize($authorName) ?></span>
            <span class="text-xs text-muted block"><?= sanitize((string)__('threads.instant_view')) ?></span>
        </div>
    </div>

    <div id="previewContent" class="thread-composer__preview-content">
        <?= sanitize($valContent) ?>
    </div>
</section>
