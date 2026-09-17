<?php

declare(strict_types=1);
?>
<div class="flex flex-wrap items-center gap-1 p-2 rounded-xl bg-dark-bg border border-dark-border/70 text-xs">
    <button type="button" data-cmd="bold" title="<?= sanitize(__('admin.modules.topics.wysiwyg_bold')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-bold"></i>
    </button>
    <button type="button" data-cmd="italic" title="<?= sanitize(__('admin.modules.topics.wysiwyg_italic')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-italic"></i>
    </button>
    <button type="button" data-cmd="underline" title="<?= sanitize(__('admin.modules.topics.wysiwyg_underline')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-underline"></i>
    </button>
    <button type="button" data-cmd="strikeThrough" title="<?= sanitize(__('admin.modules.topics.wysiwyg_strikethrough')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-strikethrough"></i>
    </button>
    <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
    <button type="button" data-cmd="formatBlock" data-val="h2" title="<?= sanitize(__('admin.modules.topics.wysiwyg_heading2')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all font-bold">
        <?= sanitize(__('admin.modules.topics.wysiwyg_heading2_label')) ?>
    </button>
    <button type="button" data-cmd="formatBlock" data-val="blockquote" title="<?= sanitize(__('admin.modules.topics.wysiwyg_quote')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-quote-left"></i>
    </button>
    <button type="button" data-cmd="formatBlock" data-val="pre" title="<?= sanitize(__('admin.modules.topics.wysiwyg_code_block')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-terminal"></i>
    </button>
    <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
    <button type="button" data-cmd="insertUnorderedList" title="<?= sanitize(__('admin.modules.topics.wysiwyg_bullet_list')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-list-ul"></i>
    </button>
    <button type="button" data-cmd="insertOrderedList" title="<?= sanitize(__('admin.modules.topics.wysiwyg_number_list')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-list-ol"></i>
    </button>
    <div class="h-4 w-px bg-dark-border/80 mx-1"></div>
    <button type="button" id="adminBtnInsertLink" title="<?= sanitize(__('admin.modules.topics.wysiwyg_add_link')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-link"></i>
    </button>
    <button type="button" id="adminBtnInsertImage" title="<?= sanitize(__('admin.modules.topics.wysiwyg_add_image')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-image"></i>
    </button>
    <button type="button" id="adminBtnInsertEmoji" title="<?= sanitize(__('admin.modules.topics.wysiwyg_add_emoji')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-dark-muted hover:text-white transition-all">
        <i class="fa-solid fa-face-smile"></i>
    </button>
    <button type="button" data-cmd="removeFormat" title="<?= sanitize(__('admin.modules.topics.wysiwyg_clear_format')) ?>" class="wysiwyg-btn p-2 rounded-lg hover:bg-dark-surface text-rose-400 hover:text-rose-300 transition-all ml-auto">
        <i class="fa-solid fa-eraser"></i>
    </button>
</div>
