<?php

declare(strict_types=1);

use App\View\Components\Forum\BreadcrumbComponent;

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('attachment_uploader_css')
    ->enqueue('thread_composer_css')
    ->enqueue('threads_form_js')
    ->enqueue('attachment_uploader_js')
    ->enqueue('rich_editor_css')
    ->enqueue('rich_editor_js')
    ->enqueue('poll_css')
    ->enqueue('poll_js');

$isEdit = !empty($isEdit);
$categories = $categories ?? [];
$prefixes = $prefixes ?? [];
$thread = $thread ?? null;

$formAction = $formAction ?? ($isEdit
    ? (route('threads.update', ['id' => (string)($thread->id ?? 0)]))
    : (route('threads.store')));

$rawValTitle = (string)($oldTitle ?? ($thread->title ?? ''));
$valTitle = function_exists('localized_value') ? localized_value($rawValTitle) : $rawValTitle;
$valCategoryId = (int)($oldCategoryId ?? ($selectedCategoryId ?? ($selectedCategory ?? ($thread->category_id ?? 0))));
$valPrefixId = (int)($oldPrefixId ?? ($selectedPrefixId ?? ($selectedPrefix ?? ($thread->prefix_id ?? 0))));
$valPinned = !empty($isPinned ?? ($thread->is_pinned ?? false));
$valLocked = !empty($isLocked ?? ($thread->is_locked ?? false));
$valAdult = !empty($isAdult ?? ($thread->is_adult ?? false));
$rawValContent = (string)($oldContent ?? ($content ?? ($thread->content ?? '')));
$valContent = function_exists('localized_value') ? localized_value($rawValContent) : $rawValContent;
$isGuest = !empty($isGuest);
$guestNickname = (string)($guestNickname ?? ($oldGuestNickname ?? ''));
if (empty($error) && !empty($_SESSION['flash_error'])) {
    $error = (string)$_SESSION['flash_error'];
    unset($_SESSION['flash_error']);
}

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
            'label' => localized_value((string)($selectedCategoryObj->name ?? '')),
            'url' => $catUrl,
            'active' => false,
        ];
    }
    if ($thread !== null) {
        $tUrl = thread_url($thread);
        $breadcrumbsList[] = [
            'label' => localized_value((string)($thread->title ?? '')),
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
            'label' => localized_value((string)($selectedCategoryObj->name ?? '')),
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

        <form id="<?= $isEdit ? 'threadEditForm' : 'threadForm' ?>" action="<?= sanitize($formAction) ?>" method="POST" enctype="multipart/form-data" class="thread-composer__card"<?= (!$isEdit && $isGuest) ? ' data-require-guest-nickname="true"' : '' ?>>
            <?= csrf_field() ?>
            <?php if ($isEdit): ?>
                <input type="hidden" name="_method" value="PUT">
            <?php endif; ?>

            <div id="threadFormValidationSummary" class="thread-composer__error-alert <?= empty($error) ? 'hidden' : '' ?>" role="alert" aria-live="polite" data-default-message="<?= sanitize((string)__('threads.validation_error_summary')) ?>">
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <div>
                    <div class="font-bold"><?= sanitize((string)__('threads.validation_error_title')) ?></div>
                    <div id="threadFormValidationMessage"><?= sanitize((string)($error ?? '')) ?></div>
                </div>
            </div>

            <div id="draftStatusWrapper" class="flex items-center justify-between text-xs text-muted mb-3 px-1 hidden" aria-live="polite">
                <span id="draftSavedIndicator" class="inline-flex items-center gap-1.5 text-slate-400">
                    <i class="fa-solid fa-cloud-arrow-up text-emerald-400" aria-hidden="true"></i>
                    <span id="draftSavedText"><?= sanitize((string)__('threads.draft_saved')) ?></span>
                </span>
            </div>

            <?php load_partial('threads/partials/form/fields', get_defined_vars()); ?>
            <?php load_partial('threads/partials/form/attachments', get_defined_vars()); ?>
            <?php load_partial('threads/partials/form/options-actions', get_defined_vars()); ?>
        </form>

        <?php load_partial('threads/partials/form/preview-panel', get_defined_vars()); ?>
    </div>
</div>
