<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('admin_topics_js');

$updateUrl = route('admin.topics.update', ['id' => $thread->id]);
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-pen-to-square"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize(__('admin.modules.topics.edit_topic')) ?>: <?= sanitize($thread->title) ?></span>
                </h1>
                <p class="admin-page-hero__subtitle"><?= sanitize(__('admin.modules.topics.edit_topic_desc')) ?></p>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.topics') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.cancel')) ?></span>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-7 space-y-6">
            <form id="adminTopicEditForm" action="<?= $updateUrl ?>" method="POST" class="space-y-6">
                <?= function_exists('csrf_field') ? csrf_field() : '' ?>

                <div class="admin-panel space-y-4">
                    <div class="admin-field-group">
                        <label class="admin-field-label" for="adminInputTitle">
                            <span><?= sanitize(__('admin.modules.topics.topic_title')) ?></span>
                            <span class="admin-field-required required-tooltip" aria-hidden="true" data-tooltip="<?= sanitize((string)__('errors.required_field')) ?>">*</span>
                        </label>
                        <div class="admin-field-with-icon">
                            <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-heading"></i></span>
                            <input type="text" id="adminInputTitle" name="title" required value="<?= sanitize($thread->title) ?>" class="admin-field admin-field--with-icon">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="admin-field-group">
                            <label class="admin-field-label" for="adminSelectCategory">
                                <span><?= sanitize(__('admin.modules.categories.title')) ?></span>
                            </label>
                            <div class="admin-select-wrap">
                                <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-folder"></i></span>
                                <select id="adminSelectCategory" name="category_id" data-searchable="true" class="admin-select admin-select--with-icon">
                                    <?php foreach ($categories ?? [] as $c): ?>
                                        <option value="<?= $c->id ?>" <?= $thread->category_id == $c->id ? 'selected' : '' ?>>
                                            <?= sanitize($c->name) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="admin-select-chevron" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>
                            </div>
                        </div>
                        <div class="admin-field-group">
                            <label class="admin-field-label" for="adminSelectPrefix">
                                <span><?= sanitize(__('threads.prefix_label')) ?></span>
                            </label>
                            <div class="admin-select-wrap">
                                <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-tags"></i></span>
                                <select id="adminSelectPrefix" name="prefix_id" class="admin-select admin-select--with-icon">
                                    <option value=""><?= sanitize(__('threads.no_prefix')) ?></option>
                                    <?php foreach ($prefixes ?? [] as $p): ?>
                                        <option value="<?= $p->id ?>" <?= ($thread->prefix_id ?? null) == $p->id ? 'selected' : '' ?>>
                                            <?= sanitize($p->title ?? $p->name ?? '') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <span class="admin-select-chevron" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>
                            </div>
                        </div>
                    </div>

                    <div class="admin-field-group">
                        <label class="admin-field-label" for="adminSelectUser">
                            <span><?= sanitize(__('admin.modules.topics.owner_change')) ?></span>
                        </label>
                        <div class="admin-select-wrap">
                            <span class="admin-field-icon" aria-hidden="true"><i class="fa-solid fa-user"></i></span>
                            <select id="adminSelectUser" name="user_id" data-searchable="true" class="admin-select admin-select--with-icon">
                                <?php foreach ($users ?? [] as $u): ?>
                                    <option value="<?= $u->id ?>" <?= $thread->user_id == $u->id ? 'selected' : '' ?>>
                                        <?= sanitize($u->username) . ' (ID: #' . $u->id . ')' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <span class="admin-select-chevron" aria-hidden="true"><i class="fa-solid fa-chevron-down"></i></span>
                        </div>
                        <p class="admin-field-help"><?= sanitize(__('admin.modules.topics.owner_change_desc')) ?></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <label class="admin-panel flex items-center justify-between p-4 cursor-pointer">
                        <div class="flex items-center gap-3">
                            <div class="admin-panel__icon text-emerald-400">
                                <i class="fa-solid fa-thumbtack"></i>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-white"><?= sanitize(__('threads.pin_label')) ?></span>
                                <span class="block text-[11px] text-dark-muted"><?= sanitize(__('admin.modules.topics.pin_keep')) ?></span>
                            </div>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" id="togglePinned" name="is_pinned" value="1" <?= !empty($thread->is_pinned) ? 'checked' : '' ?> class="sr-only peer">
                            <div class="custom-switch-track switch-emerald"></div>
                        </div>
                    </label>

                    <label class="admin-panel flex items-center justify-between p-4 cursor-pointer">
                        <div class="flex items-center gap-3">
                            <div class="admin-panel__icon text-amber-400">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                            <div>
                                <span class="block text-xs font-bold text-white"><?= sanitize(__('threads.lock_label')) ?></span>
                                <span class="block text-[11px] text-dark-muted"><?= sanitize(__('admin.modules.topics.lock_comment')) ?></span>
                            </div>
                        </div>
                        <div class="relative inline-flex items-center shrink-0">
                            <input type="checkbox" id="toggleLocked" name="is_locked" value="1" <?= !empty($thread->is_locked) ? 'checked' : '' ?> class="sr-only peer">
                            <div class="custom-switch-track switch-amber"></div>
                        </div>
                    </label>
                </div>

                <div class="admin-panel space-y-3">
                    <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
                        <label class="form-label flex items-center gap-2 m-0">
                            <i class="fa-solid fa-align-left text-brand-400"></i>
                            <span><?= sanitize(__('admin.modules.topics.content')) ?></span>
                        </label>
                        <button type="button" id="adminBtnToggleCode" class="admin-btn admin-btn--secondary py-1 px-2.5">
                            <i class="fa-solid fa-code"></i>
                            <span><?= sanitize(__('admin.modules.topics.editor_code_toggle')) ?></span>
                        </button>
                    </div>

                    <?php \App\Core\FileLoader::include('theme.default.admin_wysiwyg_toolbar', get_defined_vars()); ?>

                    <div id="adminEditorVisual" contenteditable="true" class="min-h-[220px] max-h-[400px] overflow-y-auto bg-dark-bg border border-dark-border/80 rounded-xl p-4 text-sm text-white focus:outline-none focus:border-brand-500 leading-relaxed shadow-inner">
                        <?= sanitize((string)($thread->content ?? '')) ?>
                    </div>

                    <textarea id="adminInputContent" name="content" rows="8" class="hidden"><?= sanitize((string)($thread->content ?? '')) ?></textarea>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="submit" class="admin-btn admin-btn--primary px-6 py-3">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span><?= sanitize(__('admin.common.save')) ?></span>
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-5 space-y-6 sticky top-6">
            <div class="admin-panel space-y-5">
                <div class="flex items-center justify-between border-b border-dark-border/60 pb-3">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-emerald-400">
                        <i class="fa-solid fa-eye text-sm"></i>
                        <span><?= sanitize(__('admin.modules.topics.admin_sim_title')) ?></span>
                    </div>
                    <span class="badge badge-emerald"><?= sanitize(__('threads.instant_view')) ?></span>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span id="adminPreviewPrefixBadge" class="hidden badge badge-primary">
                            <i class="fa-solid fa-tag mr-1"></i><span id="adminPreviewPrefixText"><?= sanitize(__('threads.no_prefix')) ?></span>
                        </span>
                        <span id="adminPreviewCategoryBadge" class="badge">
                            <i class="fa-solid fa-folder mr-1 text-amber-400"></i><span id="adminPreviewCategoryText"><?= sanitize(__('messages.default_category')) ?></span>
                        </span>
                        <span id="adminPreviewPinnedBadge" class="<?= !empty($thread->is_pinned) ? '' : 'hidden' ?> badge badge-emerald">
                            <i class="fa-solid fa-thumbtack mr-1"></i><?= sanitize(__('threads.pin_label')) ?>
                        </span>
                        <span id="adminPreviewLockedBadge" class="<?= !empty($thread->is_locked) ? '' : 'hidden' ?> badge badge-amber">
                            <i class="fa-solid fa-lock mr-1"></i><?= sanitize(__('threads.lock_label')) ?>
                        </span>
                    </div>

                    <h2 id="adminPreviewTitle" class="text-lg font-bold text-white leading-snug m-0 break-words">
                        <?= sanitize($thread->title) ?>
                    </h2>

                    <div class="flex items-center gap-3 text-xs text-dark-muted border-b border-dark-border/40 pb-3 pt-1">
                        <div class="w-7 h-7 rounded-full bg-brand-600/30 text-brand-300 font-bold flex items-center justify-center text-xs">
                            A
                        </div>
                        <div>
                            <span id="adminPreviewAuthorName" class="font-bold text-white"><?= sanitize(__('threads.sys_admin')) ?></span>
                            <span class="text-[10px] text-dark-muted block"><?= sanitize(__('messages.created')) ?>: <?= sanitize($thread->created_at) ?> • <?= $thread->views ?? 0 ?> <?= sanitize(__('messages.views')) ?></span>
                        </div>
                    </div>
                </div>

                <div id="adminPreviewContent" class="text-xs text-dark-muted leading-relaxed space-y-2 min-h-[80px] p-3 rounded-xl bg-dark-bg/60 border border-dark-border/40 break-words">
                    <?= sanitize(__('admin.modules.topics.admin_saved_preview')) ?>
                </div>

                <div class="pt-3 border-t border-dark-border/60 space-y-4">
                    <div class="flex items-center justify-between">
                        <h4 class="text-xs font-bold uppercase tracking-wider text-white m-0 flex items-center gap-2">
                            <i class="fa-solid fa-comments text-brand-400"></i>
                            <span><?= sanitize(__('admin.modules.topics.simulated_replies')) ?> (<span id="adminSimRepliesCount">2</span>)</span>
                        </h4>
                        <button type="button" id="adminBtnAddSimReply" class="admin-btn admin-btn--primary py-1 px-2.5">
                            <i class="fa-solid fa-plus text-[10px]"></i>
                            <span><?= sanitize(__('admin.modules.topics.add_sample_reply')) ?></span>
                        </button>
                    </div>

                    <div id="adminSimRepliesContainer" class="space-y-3">
                        <div class="p-3.5 rounded-xl bg-dark-bg/80 border border-dark-border/60 space-y-2 relative">
                            <div class="flex items-center justify-between text-xs">
                                <div class="flex items-center gap-2">
                                    <div class="w-6 h-6 rounded-full bg-indigo-600/40 text-indigo-300 font-bold flex items-center justify-center text-[10px]">M</div>
                                    <span class="font-bold text-white"><?= sanitize(__('admin.modules.topics.moderator_role')) ?></span>
                                </div>
                                <span class="text-[10px] text-dark-muted font-mono"><?= sanitize(__('messages.created_just_now')) ?></span>
                            </div>
                            <p class="text-xs text-dark-muted leading-relaxed m-0">
                                <?= sanitize(__('admin.modules.topics.admin_saved_preview')) ?>
                            </p>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>
