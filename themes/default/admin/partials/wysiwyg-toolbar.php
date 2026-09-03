<?php

declare(strict_types=1);
?>
<div class="flex flex-wrap items-center gap-1 p-2 rounded-xl bg-dark-bg border border-dark-border/70 text-xs">
    <button type="button" data-cmd="bold" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_bold'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-bold"></i>
    </button>
    <button type="button" data-cmd="italic" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_italic'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-italic"></i>
    </button>
    <button type="button" data-cmd="underline" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_underline'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-underline"></i>
    </button>
    <button type="button" data-cmd="strikeThrough" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_strikethrough'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-strikethrough"></i>
    </button>
    <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
    <button type="button" data-cmd="formatBlock" data-val="h2" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_heading2'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all font-bold">
        <?= htmlspecialchars(__('admin.modules.topics.wysiwyg_heading2_label'), ENT_QUOTES, 'UTF-8') ?>
    </button>
    <button type="button" data-cmd="formatBlock" data-val="blockquote" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_quote'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-quote-left"></i>
    </button>
    <button type="button" data-cmd="formatBlock" data-val="pre" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_code_block'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-terminal"></i>
    </button>
    <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
    <button type="button" data-cmd="insertUnorderedList" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_bullet_list'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-list-ul"></i>
    </button>
    <button type="button" data-cmd="insertOrderedList" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_number_list'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-list-ol"></i>
    </button>
    <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
    <button type="button" id="adminBtnInsertLink" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_add_link'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-link"></i>
    </button>
    <button type="button" id="adminBtnInsertImage" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_add_image'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-image"></i>
    </button>
    <button type="button" id="adminBtnInsertEmoji" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_add_emoji'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-face-smile"></i>
    </button>
    <button type="button" data-cmd="removeFormat" title="<?= htmlspecialchars(__('admin.modules.topics.wysiwyg_clear_format'), ENT_QUOTES, 'UTF-8') ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-rose-400 hover:text-rose-300 transition-all ml-auto">
        <i class="fa-solid fa-eraser"></i>
    </button>
</div>
