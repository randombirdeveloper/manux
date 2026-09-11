<?php

declare(strict_types=1);

use App\View\Theme\ThemeHookEngine;

$isEdit = !empty($isEdit);
$categories = $categories ?? [];
$prefixes = $prefixes ?? [];
$thread = $thread ?? null;

$formAction = $formAction ?? ($isEdit
    ? (function_exists('route') ? route('threads.update', ['id' => (string)($thread->id ?? 0)]) : url('/threads/' . ($thread->id ?? 0)))
    : (function_exists('route') ? route('threads.store') : url('/threads')));

$valTitle = (string)($oldTitle ?? ($thread->title ?? ''));
$valCategoryId = (int)($selectedCategoryId ?? ($selectedCategory ?? ($thread->category_id ?? 0)));
$valPrefixId = (int)($selectedPrefixId ?? ($selectedPrefix ?? ($thread->prefix_id ?? 0)));
$valPinned = !empty($isPinned ?? ($thread->is_pinned ?? false));
$valLocked = !empty($isLocked ?? ($thread->is_locked ?? false));
$valContent = (string)($oldContent ?? ($content ?? ($thread->content ?? '')));

$pageHeaderTitle = $isEdit ? __('theme.postbit.edit') : __('threads.create_title');
$pageHeaderDesc = $isEdit ? __('threads.edit_desc') : __('threads.create_desc');
$submitButtonText = $isEdit ? __('threads.save_changes') : __('messages.submit');
$submitButtonIcon = $isEdit ? 'fa-floppy-disk' : 'fa-paper-plane';

$authorName = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? __('components.forum.author')));
$authorAvatar = (string)($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? ''));
$authorInitials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');
?>
<div class="site-container py-6">
    <?php \App\View\ViewRenderer::include(\App\Core\Path::themePartial('default', 'breadcrumbs.php'), get_defined_vars()); ?>
    <div class="mb-6 flex flex-wrap items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl lg:text-3xl font-bold text-white mb-1 tracking-tight"><?= htmlspecialchars((string)$pageHeaderTitle) ?></h1>
            <p class="text-xs text-muted mb-0"><?= htmlspecialchars((string)$pageHeaderDesc) ?></p>
        </div>
        <div class="flex items-center gap-2">
            <a href="<?= htmlspecialchars($isEdit && isset($thread->id) ? (function_exists('route') ? route('threads.show', ['id' => (string)$thread->id]) : url('/threads/' . $thread->id)) : (function_exists('route') ? route('threads.index') : url('/threads'))) ?>" class="btn btn--outline btn--sm">
                <i class="fa-solid fa-arrow-left mr-1" aria-hidden="true"></i><?= htmlspecialchars((string)__('theme.pagination.previous')) ?>
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
        <div class="lg:col-span-7 space-y-6">
            <form id="<?= $isEdit ? 'threadEditForm' : 'threadForm' ?>" action="<?= htmlspecialchars($formAction) ?>" method="POST" class="card p-6 space-y-5">
                <?= csrf_field() ?>
                <?php if ($isEdit): ?>
                    <input type="hidden" name="_method" value="PUT">
                <?php endif; ?>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="selectCategory" class="block text-xs font-semibold text-muted mb-1.5"><?= htmlspecialchars((string)__('components.navbar.categories')) ?> <span class="text-danger">*</span></label>
                        <select id="selectCategory" name="category_id" required class="form-select w-full">
                            <option value=""><?= htmlspecialchars((string)__('threads.category_select')) ?></option>
                            <?php foreach ($categories as $cat): ?>
                                <?php
                                $cId = (int)($cat->id ?? ($cat['id'] ?? 0));
                                $cName = (string)($cat->name ?? ($cat['name'] ?? ''));
                                ?>
                                <option value="<?= $cId ?>" <?= $valCategoryId === $cId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($cName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div>
                        <label for="selectPrefix" class="block text-xs font-semibold text-muted mb-1.5"><?= htmlspecialchars((string)__('threads.prefix_label')) ?></label>
                        <select id="selectPrefix" name="prefix_id" class="form-select w-full">
                            <option value=""><?= htmlspecialchars((string)__('threads.no_prefix')) ?></option>
                            <?php foreach ($prefixes as $prf): ?>
                                <?php
                                $pId = (int)($prf->id ?? ($prf['id'] ?? 0));
                                $pName = (string)($prf->name ?? ($prf['name'] ?? ''));
                                ?>
                                <option value="<?= $pId ?>" <?= $valPrefixId === $pId ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($pName) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>

                <div>
                    <label for="inputTitle" class="block text-xs font-semibold text-muted mb-1.5"><?= htmlspecialchars((string)__('threads.title_label')) ?> <span class="text-danger">*</span></label>
                    <input type="text" id="inputTitle" name="title" required maxlength="255" value="<?= htmlspecialchars($valTitle) ?>" placeholder="<?= htmlspecialchars((string)__('threads.title_placeholder')) ?>" class="form-input w-full" />
                </div>

                <div class="flex items-center gap-6 pt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-muted hover:text-white transition-colors">
                        <input type="checkbox" id="togglePinned" name="is_pinned" value="1" <?= $valPinned ? 'checked' : '' ?> class="rounded bg-subtle border-subtle text-primary focus:ring-0" />
                        <span><i class="fa-solid fa-thumbtack mr-1 text-primary"></i><?= htmlspecialchars((string)__('messages.pinned')) ?></span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer text-xs font-semibold text-muted hover:text-white transition-colors">
                        <input type="checkbox" id="toggleLocked" name="is_locked" value="1" <?= $valLocked ? 'checked' : '' ?> class="rounded bg-subtle border-subtle text-primary focus:ring-0" />
                        <span><i class="fa-solid fa-lock mr-1 text-warning"></i><?= htmlspecialchars((string)__('theme.thread.locked')) ?></span>
                    </label>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-1.5">
                        <label for="editorVisual" class="text-xs font-semibold text-muted"><?= htmlspecialchars((string)__('messages.content')) ?> <span class="text-danger">*</span></label>
                    </div>

                    <div class="wysiwyg-toolbar">
                        <button type="button" class="wysiwyg-btn" data-cmd="bold" title="<?= htmlspecialchars((string)__('threads.bold')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.bold')) ?>"><i class="fa-solid fa-bold"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="italic" title="<?= htmlspecialchars((string)__('threads.italic')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.italic')) ?>"><i class="fa-solid fa-italic"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="underline" title="<?= htmlspecialchars((string)__('threads.underline')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.underline')) ?>"><i class="fa-solid fa-underline"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="strikeThrough" title="<?= htmlspecialchars((string)__('threads.strike')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.strike')) ?>"><i class="fa-solid fa-strikethrough"></i></button>
                        <span class="wysiwyg-separator"></span>
                        <button type="button" class="wysiwyg-btn" data-cmd="formatBlock" data-val="blockquote" title="<?= htmlspecialchars((string)__('threads.quote')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.quote')) ?>"><i class="fa-solid fa-quote-left"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="formatBlock" data-val="pre" title="<?= htmlspecialchars((string)__('threads.code')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.code')) ?>"><i class="fa-solid fa-code"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="insertUnorderedList" title="<?= htmlspecialchars((string)__('threads.bullet_list')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.bullet_list')) ?>"><i class="fa-solid fa-list-ul"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="insertOrderedList" title="<?= htmlspecialchars((string)__('threads.number_list')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.number_list')) ?>"><i class="fa-solid fa-list-ol"></i></button>
                        <span class="wysiwyg-separator"></span>
                        <button type="button" id="btnInsertLink" class="wysiwyg-btn" title="<?= htmlspecialchars((string)__('threads.link')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.link')) ?>"><i class="fa-solid fa-link"></i></button>
                        <button type="button" id="btnInsertImage" class="wysiwyg-btn" title="<?= htmlspecialchars((string)__('threads.image')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.image')) ?>"><i class="fa-solid fa-image"></i></button>
                        <button type="button" id="btnInsertEmoji" class="wysiwyg-btn" title="<?= htmlspecialchars((string)__('threads.emoji')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.emoji')) ?>"><i class="fa-solid fa-face-smile"></i></button>
                        <button type="button" class="wysiwyg-btn wysiwyg-btn--danger" data-cmd="removeFormat" title="<?= htmlspecialchars((string)__('threads.clear_format')) ?>" aria-label="<?= htmlspecialchars((string)__('threads.clear_format')) ?>"><i class="fa-solid fa-eraser"></i></button>
                    </div>

                    <div id="editorVisual" contenteditable="true" aria-label="<?= htmlspecialchars((string)__('messages.content')) ?>" class="wysiwyg-editor"><?= htmlspecialchars($valContent, ENT_QUOTES, 'UTF-8') ?></div>

                    <textarea id="inputContent" name="content" rows="8" required class="hidden" aria-label="<?= htmlspecialchars((string)__('messages.content')) ?>"><?= htmlspecialchars($valContent, ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>

                <?= ThemeHookEngine::getInstance()->renderHook('thread_form_seo') ?>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="submit" class="btn btn--primary">
                        <i class="fa-solid <?= htmlspecialchars($submitButtonIcon) ?> mr-1.5" aria-hidden="true"></i>
                        <span><?= htmlspecialchars((string)$submitButtonText) ?></span>
                    </button>
                </div>
            </form>
        </div>

        <div class="lg:col-span-5 space-y-6 sticky top-6">
            <div class="card p-5 space-y-4">
                <div class="flex items-center justify-between border-b border-subtle pb-3">
                    <div class="flex items-center gap-2 text-xs font-bold uppercase tracking-wider text-primary">
                        <i class="fa-solid fa-eye text-sm" aria-hidden="true"></i>
                        <span><?= htmlspecialchars((string)__('threads.preview_title')) ?></span>
                    </div>
                    <span class="badge badge--primary text-[10px]"><?= htmlspecialchars((string)__('threads.instant_view')) ?></span>
                </div>

                <div class="space-y-3">
                    <div class="flex items-center gap-2 flex-wrap">
                        <span id="previewPrefixBadge" class="hidden badge badge--primary text-xs">
                            <i class="fa-solid fa-tag mr-1" aria-hidden="true"></i><span id="previewPrefixText"><?= htmlspecialchars((string)__('threads.no_prefix')) ?></span>
                        </span>
                        <span id="previewCategoryBadge" class="badge badge--neutral text-xs">
                            <i class="fa-solid fa-folder mr-1 text-warning" aria-hidden="true"></i><span id="previewCategoryText"><?= htmlspecialchars((string)__('messages.default_category')) ?></span>
                        </span>
                        <span id="previewPinnedBadge" class="<?= $valPinned ? '' : 'hidden' ?> badge badge--primary text-xs">
                            <i class="fa-solid fa-thumbtack mr-1" aria-hidden="true"></i><?= htmlspecialchars((string)__('messages.pinned')) ?>
                        </span>
                        <span id="previewLockedBadge" class="<?= $valLocked ? '' : 'hidden' ?> badge badge--warning text-xs">
                            <i class="fa-solid fa-lock mr-1" aria-hidden="true"></i><?= htmlspecialchars((string)__('theme.thread.locked')) ?>
                        </span>
                    </div>

                    <h2 id="previewTitle" class="text-lg font-bold text-white leading-snug m-0 break-words">
                        <?= htmlspecialchars($valTitle !== '' ? $valTitle : '...') ?>
                    </h2>

                    <div class="flex items-center gap-3 text-xs text-muted border-b border-subtle pb-3 pt-1">
                        <div class="w-7 h-7 rounded-full bg-primary/20 text-primary font-bold flex items-center justify-center text-xs">
                            <?= htmlspecialchars($authorInitials) ?>
                        </div>
                        <div>
                            <span class="font-bold text-white"><?= htmlspecialchars($authorName) ?></span>
                            <span class="text-[10px] text-muted block"><?= htmlspecialchars((string)__('threads.instant_view')) ?></span>
                        </div>
                    </div>
                </div>

                <div id="previewContent" class="text-xs text-muted leading-relaxed space-y-2 min-h-[100px] p-4 rounded-xl bg-subtle border border-subtle break-words">
                    <?= htmlspecialchars($valContent, ENT_QUOTES, 'UTF-8') ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script src="<?= asset('js/threads-form.js') ?>"></script>
