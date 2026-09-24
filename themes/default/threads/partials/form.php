<?php

declare(strict_types=1);

use App\View\Components\Forum\BreadcrumbComponent;
use App\View\Theme\ThemeHookEngine;

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('attachment_uploader_css')
    ->enqueue('thread_composer_css')
    ->enqueue('threads_form_js')
    ->enqueue('attachment_uploader_js');

$isEdit = !empty($isEdit);
$categories = $categories ?? [];
$prefixes = $prefixes ?? [];
$thread = $thread ?? null;

$formAction = $formAction ?? ($isEdit
    ? (route('threads.update', ['id' => (string)($thread->id ?? 0)]))
    : (route('threads.store')));

$valTitle = (string)($oldTitle ?? ($thread->title ?? ''));
$valCategoryId = (int)($oldCategoryId ?? ($selectedCategoryId ?? ($selectedCategory ?? ($thread->category_id ?? 0))));
$valPrefixId = (int)($oldPrefixId ?? ($selectedPrefixId ?? ($selectedPrefix ?? ($thread->prefix_id ?? 0))));
$valPinned = !empty($isPinned ?? ($thread->is_pinned ?? false));
$valLocked = !empty($isLocked ?? ($thread->is_locked ?? false));
$valAdult = !empty($isAdult ?? ($thread->is_adult ?? false));
$valContent = (string)($oldContent ?? ($content ?? ($thread->content ?? '')));

$selectedCategoryObj = null;
if ($valCategoryId > 0) {
    if (isset($category) && is_object($category) && (int)($category->id ?? 0) === $valCategoryId) {
        $selectedCategoryObj = $category;
    } else {
        foreach ($categories as $cat) {
            $cId = (int)($cat->id ?? ($cat['id'] ?? 0));
            if ($cId === $valCategoryId) {
                $selectedCategoryObj = is_object($cat) ? $cat : (object)$cat;
                break;
            }
        }
    }
}

$pageHeaderTitle = $isEdit ? __('theme.postbit.edit') : __('threads.create_title');
$pageHeaderDesc = $isEdit ? __('threads.edit_desc') : __('threads.create_desc');
$submitButtonText = $isEdit ? __('threads.save_changes') : __('threads.submit_publish');
$submitButtonIcon = $isEdit ? 'fa-floppy-disk' : 'fa-paper-plane';

$authorName = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? __('components.forum.author')));
$authorAvatar = (string)($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? ''));
$authorInitials = mb_strtoupper(mb_substr($authorName !== '' ? $authorName : 'M', 0, 2, 'UTF-8'), 'UTF-8');

$cancelUrl = $isEdit && isset($thread->id)
    ? thread_url($thread)
    : ($selectedCategoryObj !== null
        ? (route('categories.show', ['slug' => (string)($selectedCategoryObj->slug ?? $selectedCategoryObj->id), 'id' => (string)$selectedCategoryObj->id]))
        : (route('threads.index')));

$breadcrumbsList = [
    [
        'label' => (string)__('theme.breadcrumbs.home'),
        'url' => route('forum.index'),
        'active' => false,
    ],
];

if ($isEdit) {
    if ($selectedCategoryObj !== null) {
        $cSlug = (string)($selectedCategoryObj->slug ?? (string)($selectedCategoryObj->id ?? 0));
        $catUrl = function_exists('route')
            ? route('categories.show', ['slug' => $cSlug, 'id' => (string)($selectedCategoryObj->id ?? 0)])
            : route('categories.show', ['slug' => $cSlug]);
        $breadcrumbsList[] = [
            'label' => (string)($selectedCategoryObj->name ?? ''),
            'url' => $catUrl,
            'active' => false,
        ];
    }
    if ($thread !== null) {
        $tUrl = thread_url($thread);
        $breadcrumbsList[] = [
            'label' => (string)($thread->title ?? ''),
            'url' => $tUrl,
            'active' => false,
        ];
    }
    $breadcrumbsList[] = [
        'label' => (string)__('theme.postbit.edit'),
        'url' => '#',
        'active' => true,
    ];
} else {
    if ($selectedCategoryObj !== null && !empty($oldCategoryId)) {
        $cSlug = (string)($selectedCategoryObj->slug ?? (string)($selectedCategoryObj->id ?? 0));
        $catUrl = function_exists('route')
            ? route('categories.show', ['slug' => $cSlug, 'id' => (string)($selectedCategoryObj->id ?? 0)])
            : route('categories.show', ['slug' => $cSlug]);
        $breadcrumbsList[] = [
            'label' => (string)($selectedCategoryObj->name ?? ''),
            'url' => $catUrl,
            'active' => false,
        ];
    }
    $breadcrumbsList[] = [
        'label' => (string)__('threads.create_title'),
        'url' => '#',
        'active' => true,
    ];
}
?>

<div class="site-container py-6">
    <div class="thread-composer">
        <div class="thread-composer__breadcrumb">
            <?= (new BreadcrumbComponent())->render(['show_home' => false], ['breadcrumbs' => $breadcrumbsList]) ?>
        </div>

        <div class="thread-composer__header">
            <h1 class="thread-composer__title"><?= sanitize((string)$pageHeaderTitle) ?></h1>
            <p class="thread-composer__desc"><?= sanitize((string)$pageHeaderDesc) ?></p>
        </div>

        <form id="<?= $isEdit ? 'threadEditForm' : 'threadForm' ?>" action="<?= sanitize($formAction) ?>" method="POST" enctype="multipart/form-data" class="thread-composer__card">
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="_method" value="PUT">
            <?php endif; ?>

            <?php if (!empty($error)): ?>
                <div class="thread-composer__error-alert" role="alert">
                    <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                    <div>
                        <div class="font-bold"><?= sanitize((string)__('threads.validation_error_title')) ?></div>
                        <div><?= sanitize((string)$error) ?></div>
                    </div>
                </div>
            <?php endif; ?>

            <?php if (!empty($isGuest)): ?>
                <div class="thread-composer__field">
                    <label for="inputGuestNickname" class="thread-composer__label">
                        <?= sanitize((string)__('auth.guest_nickname_label')) ?> <span class="required">*</span>
                    </label>
                    <input type="text" id="inputGuestNickname" name="guest_nickname" required minlength="3" maxlength="30" value="<?= sanitize((string)($guestNickname ?? '')) ?>" placeholder="<?= sanitize((string)__('auth.guest_nickname_placeholder')) ?>" class="form-input" />
                    <p class="text-xs text-muted mt-1"><?= sanitize((string)__('threads.guest_posting_notice')) ?></p>
                </div>
            <?php endif; ?>

            <div class="thread-composer__field">
                <label for="inputTitle" class="thread-composer__label">
                    <?= sanitize((string)__('threads.title_label')) ?> <span class="required">*</span>
                </label>
                <input type="text" id="inputTitle" name="title" required maxlength="255" value="<?= sanitize($valTitle) ?>" placeholder="<?= sanitize((string)__('threads.title_placeholder')) ?>" class="form-input" />
            </div>

            <div class="thread-composer__grid-2">
                <div class="thread-composer__field">
                    <label for="selectCategory" class="thread-composer__label">
                        <?= sanitize((string)__('components.navbar.categories')) ?> <span class="required">*</span>
                    </label>
                    <select id="selectCategory" name="category_id" required class="form-select">
                        <option value=""><?= sanitize((string)__('threads.category_select')) ?></option>
                        <?php foreach ($categories as $cat): ?>
                            <?php
                            $cId = (int)($cat->id ?? ($cat['id'] ?? 0));
                            $rawName = $cat->name ?? ($cat['name'] ?? '');
                            $cName = localized_value($rawName);
                            ?>
                            <option value="<?= $cId ?>" <?= $valCategoryId === $cId ? 'selected' : '' ?>>
                                <?= sanitize($cName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="thread-composer__field">
                    <label for="selectPrefix" class="thread-composer__label">
                        <?= sanitize((string)__('threads.prefix_label')) ?>
                    </label>
                    <select id="selectPrefix" name="prefix_id" class="form-select">
                        <option value=""><?= sanitize((string)__('threads.no_prefix')) ?></option>
                        <?php foreach ($prefixes as $prf): ?>
                            <?php
                            $pId = (int)($prf->id ?? ($prf['id'] ?? 0));
                            $pName = (string)($prf->name ?? ($prf['name'] ?? ''));
                            ?>
                            <option value="<?= $pId ?>" <?= $valPrefixId === $pId ? 'selected' : '' ?>>
                                <?= sanitize($pName) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="thread-composer__field">
                <label for="editorVisual" class="thread-composer__label">
                    <?= sanitize((string)__('messages.content')) ?> <span class="required">*</span>
                </label>
                <div class="thread-composer__editor-wrapper">
                    <div class="wysiwyg-toolbar" role="toolbar" aria-label="<?= sanitize((string)__('messages.content')) ?>">
                        <button type="button" class="wysiwyg-btn" data-cmd="bold" title="<?= sanitize((string)__('threads.bold')) ?>" aria-label="<?= sanitize((string)__('threads.bold')) ?>"><i class="fa-solid fa-bold"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="italic" title="<?= sanitize((string)__('threads.italic')) ?>" aria-label="<?= sanitize((string)__('threads.italic')) ?>"><i class="fa-solid fa-italic"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="underline" title="<?= sanitize((string)__('threads.underline')) ?>" aria-label="<?= sanitize((string)__('threads.underline')) ?>"><i class="fa-solid fa-underline"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="strikeThrough" title="<?= sanitize((string)__('threads.strike')) ?>" aria-label="<?= sanitize((string)__('threads.strike')) ?>"><i class="fa-solid fa-strikethrough"></i></button>
                        <span class="wysiwyg-separator"></span>
                        <button type="button" class="wysiwyg-btn" data-cmd="formatBlock" data-val="blockquote" title="<?= sanitize((string)__('threads.quote')) ?>" aria-label="<?= sanitize((string)__('threads.quote')) ?>"><i class="fa-solid fa-quote-left"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="formatBlock" data-val="pre" title="<?= sanitize((string)__('threads.code')) ?>" aria-label="<?= sanitize((string)__('threads.code')) ?>"><i class="fa-solid fa-code"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="insertUnorderedList" title="<?= sanitize((string)__('threads.bullet_list')) ?>" aria-label="<?= sanitize((string)__('threads.bullet_list')) ?>"><i class="fa-solid fa-list-ul"></i></button>
                        <button type="button" class="wysiwyg-btn" data-cmd="insertOrderedList" title="<?= sanitize((string)__('threads.number_list')) ?>" aria-label="<?= sanitize((string)__('threads.number_list')) ?>"><i class="fa-solid fa-list-ol"></i></button>
                        <span class="wysiwyg-separator"></span>
                        <button type="button" id="btnInsertLink" class="wysiwyg-btn" title="<?= sanitize((string)__('threads.link')) ?>" aria-label="<?= sanitize((string)__('threads.link')) ?>"><i class="fa-solid fa-link"></i></button>
                        <button type="button" id="btnInsertImage" class="wysiwyg-btn" title="<?= sanitize((string)__('threads.image')) ?>" aria-label="<?= sanitize((string)__('threads.image')) ?>"><i class="fa-solid fa-image"></i></button>
                        <button type="button" id="btnInsertEmoji" class="wysiwyg-btn" title="<?= sanitize((string)__('threads.emoji')) ?>" aria-label="<?= sanitize((string)__('threads.emoji')) ?>"><i class="fa-solid fa-face-smile"></i></button>
                        <?= ThemeHookEngine::getInstance()->renderHook('threads_editor_toolbar') ?>
                        <button type="button" class="wysiwyg-btn wysiwyg-btn--danger" data-cmd="removeFormat" title="<?= sanitize((string)__('threads.clear_format')) ?>" aria-label="<?= sanitize((string)__('threads.clear_format')) ?>"><i class="fa-solid fa-eraser"></i></button>
                    </div>

                    <div id="editorVisual" contenteditable="true" aria-label="<?= sanitize((string)__('messages.content')) ?>" class="wysiwyg-editor"><?= sanitize($valContent) ?></div>
                    <textarea id="inputContent" name="content" rows="8" required class="hidden" aria-label="<?= sanitize((string)__('messages.content')) ?>"><?= sanitize($valContent) ?></textarea>
                </div>
            </div>

            <div class="attachment-uploader"
                 data-attachment-uploader
                 data-upload-url="/api/v1/attachments"
                 data-max-files="<?= (int)($attachmentSettings['max_files'] ?? 5) ?>"
                 data-max-bytes="<?= (int)(($attachmentSettings['max_size_mb'] ?? 5) * 1024 * 1024) ?>"
                 data-allowed-exts="<?= sanitize((string)($attachmentSettings['allowed_exts'] ?? 'png,jpg,jpeg,webp,gif,pdf,zip,txt')) ?>"
                 data-msg-too-large="<?= sanitize((string)__('plugins.attachment.file_too_large', ['max' => ':max'])) ?>"
                 data-msg-invalid-ext="<?= sanitize((string)__('plugins.attachment.invalid_extension', ['ext' => ':ext'])) ?>"
                 data-msg-limit-reached="<?= sanitize((string)__('plugins.attachment.upload_count_limit', ['max' => ':max'])) ?>"
                 data-msg-upload-error="<?= sanitize((string)__('theme.postbit.operation_failed')) ?>"
                 data-msg-confirm-delete="<?= sanitize((string)__('admin.modules.media.confirm_delete')) ?>">

                <label class="thread-composer__label">
                    <i class="fa-solid fa-paperclip text-primary" aria-hidden="true"></i>
                    <span><?= sanitize((string)__('plugins.attachment.attached_files')) ?></span>
                </label>

                <div class="attachment-dropzone" data-dropzone>
                    <input type="file" multiple class="hidden" data-file-input accept="<?= sanitize(implode(',', array_map(static fn($e) => '.' . trim($e), explode(',', (string)($attachmentSettings['allowed_exts'] ?? 'png,jpg,jpeg,webp,gif,pdf,zip,txt'))))) ?>">
                    <div class="attachment-dropzone-icon">
                        <i class="fa-solid fa-cloud-arrow-up"></i>
                    </div>
                    <p class="attachment-dropzone-text">
                        <?= sanitize((string)__('plugins.attachment.upload_drag_drop')) ?>
                        <span class="attachment-dropzone-browse"><?= sanitize((string)__('plugins.attachment.upload_browse')) ?></span>
                    </p>
                    <span class="attachment-dropzone-hint">
                        <?= sanitize((string)__('plugins.attachment.upload_limits_hint', [
                            'max' => (string)($attachmentSettings['max_size_mb'] ?? 5),
                            'exts' => (string)($attachmentSettings['allowed_exts'] ?? 'png,jpg,jpeg,webp,gif,pdf,zip,txt'),
                        ])) ?>
                    </span>
                </div>

                <div class="attachment-items-grid" data-attachment-list>
                    <?php if (!empty($threadAttachments)): ?>
                        <?php foreach ($threadAttachments as $att): ?>
                            <div class="attachment-item" data-attachment-item data-attachment-id="<?= (int)$att->id ?>">
                                <div class="attachment-thumb-icon">
                                    <?php if ($att->isImage()): ?>
                                        <img class="attachment-thumb" src="/attachments/<?= (int)$att->id ?>/image/320.webp" alt="">
                                    <?php else: ?>
                                        <i class="fa-solid fa-file"></i>
                                    <?php endif; ?>
                                </div>
                                <div class="attachment-info">
                                    <span class="attachment-name" title="<?= sanitize((string)$att->file_name) ?>"><?= sanitize((string)$att->file_name) ?></span>
                                    <div class="attachment-meta">
                                        <span><?= round((int)$att->file_size / 1024, 1) . ' KB' ?></span>
                                    </div>
                                </div>
                                <button type="button" class="attachment-remove-btn" data-remove-btn aria-label="<?= sanitize((string)__('plugins.attachment.remove_attachment')) ?>">
                                    <i class="fa-solid fa-xmark"></i>
                                </button>
                                <input type="hidden" name="attachment_ids[]" value="<?= (int)$att->id ?>" data-attachment-input="<?= (int)$att->id ?>">
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

            <div class="thread-composer__options">
                <label class="thread-composer__checkbox-label">
                    <input type="checkbox" id="togglePinned" name="is_pinned" value="1" class="form-checkbox" <?= $valPinned ? 'checked' : '' ?> />
                    <span><i class="fa-solid fa-thumbtack mr-1 text-primary"></i><?= sanitize((string)__('messages.pinned')) ?></span>
                </label>

                <label class="thread-composer__checkbox-label">
                    <input type="checkbox" id="toggleLocked" name="is_locked" value="1" class="form-checkbox" <?= $valLocked ? 'checked' : '' ?> />
                    <span><i class="fa-solid fa-lock mr-1 text-warning"></i><?= sanitize((string)__('theme.thread.locked')) ?></span>
                </label>

                <label class="thread-composer__checkbox-label">
                    <input type="checkbox" id="toggleAdult" name="is_adult" value="1" class="form-checkbox" <?= $valAdult ? 'checked' : '' ?> />
                    <span><i class="fa-solid fa-shield-halved mr-1 text-rose-500"></i><?= sanitize((string)__('adult_content.is_adult_field')) ?></span>
                </label>
            </div>

            <?= ThemeHookEngine::getInstance()->renderHook('thread_form_seo', isset($thread->id) ? [(int)$thread->id] : []) ?>

            <div class="thread-composer__actions">
                <a href="<?= sanitize($cancelUrl) ?>" class="thread-composer__btn thread-composer__btn--cancel">
                    <i class="fa-solid fa-xmark" aria-hidden="true"></i>
                    <span><?= sanitize((string)__('threads.cancel')) ?></span>
                </a>

                <div class="thread-composer__actions-group">
                    <button type="button" id="btnTogglePreview" class="thread-composer__btn thread-composer__btn--preview" aria-expanded="false" aria-controls="threadPreviewPanel">
                        <i class="fa-solid fa-eye" aria-hidden="true"></i>
                        <span id="btnTogglePreviewText"><?= sanitize((string)__('threads.preview_toggle')) ?></span>
                    </button>

                    <button type="submit" class="thread-composer__btn thread-composer__btn--submit">
                        <i class="fa-solid <?= sanitize($submitButtonIcon) ?>" aria-hidden="true"></i>
                        <span><?= sanitize((string)$submitButtonText) ?></span>
                    </button>
                </div>
            </div>
        </form>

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
    </div>
</div>

