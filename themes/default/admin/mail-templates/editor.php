<?php

declare(strict_types=1);

$template = $template ?? null;
$version = $version ?? null;
$isDraft = $isDraft ?? true;
$purposes = $purposes ?? [];
$layouts = $layouts ?? [];
$blocksCatalog = $blocksCatalog ?? [];
$purposeObj = $purposeObj ?? null;
$currentLocale = $currentLocale ?? 'tr';

$locales = ['tr' => __('admin.header.language_tr'), 'en' => __('admin.header.language_en'), 'de' => __('admin.header.language_de')];
$initialSubjectTranslations = $version ? $version->subject_translations : [];
$initialPreheaderTranslations = $version && $version->preheader_translations ? $version->preheader_translations : [];
$initialDocuments = $version ? $version->documents : [];

$initialLayoutId = $version ? $version->layout_id : ($template ? $template->layout_id : 'minimal');
$versionNumber = (int)($version->version ?? 1);
?>

<div class="admin-page-container mail-editor-container">
    <div class="mail-editor-header">
        <div class="flex items-center gap-3">
            <a href="<?= route('admin.mail_templates') ?>" class="admin-btn admin-btn--secondary admin-btn--sm">
                <i class="fa-solid fa-arrow-left"></i>
            </a>
            <div>
                <h2 class="m-0 text-base font-bold flex items-center gap-2">
                    <span><?= sanitize($template->name) ?></span>
                    <?php if ($isDraft): ?>
                        <span class="mail-status-badge--draft">
                            <?= sanitize(__('mail_templates.status_draft')) ?> <?= sanitize(__('mail_templates.version_tag', ['version' => $versionNumber])) ?>
                        </span>
                    <?php else: ?>
                        <span class="mail-status-badge--published">
                            <?= sanitize(__('mail_templates.status_published')) ?> <?= sanitize(__('mail_templates.version_tag', ['version' => $versionNumber])) ?>
                        </span>
                    <?php endif; ?>
                </h2>
                <span class="text-xs text-muted">
                    <?= sanitize($purposeObj ? $purposeObj->getName() : $template->purpose) ?>
                </span>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <div class="locale-switcher inline-flex">
                <?php foreach ($locales as $locKey => $locName): ?>
                    <button type="button" class="locale-tab-btn <?= $currentLocale === $locKey ? 'active' : '' ?>" data-locale="<?= sanitize($locKey) ?>">
                        <?= sanitize(strtoupper($locKey)) ?>
                    </button>
                <?php endforeach; ?>
            </div>

            <button type="button" id="btn-test-send" class="admin-btn admin-btn--secondary admin-btn--sm">
                <i class="fa-solid fa-paper-plane mr-1"></i>
                <span><?= sanitize(__('mail_templates.send_test')) ?></span>
            </button>

            <button type="button" id="btn-save-draft" class="admin-btn admin-btn--secondary admin-btn--sm">
                <i class="fa-solid fa-save mr-1"></i>
                <span><?= sanitize(__('mail_templates.save_draft')) ?></span>
            </button>

            <button type="button" id="btn-publish" class="admin-btn admin-btn--primary admin-btn--sm">
                <i class="fa-solid fa-cloud-arrow-up mr-1"></i>
                <span><?= sanitize(__('mail_templates.publish')) ?></span>
            </button>
        </div>
    </div>

    <div class="mail-editor-layout">
        <div class="mail-editor-sidebar-left">
            <div class="mb-4">
                <label class="admin-form-label mb-1 block">
                    <?= sanitize(__('mail_templates.layout')) ?>
                </label>
                <select id="editor-layout-select" class="admin-form-input w-full">
                    <?php foreach ($layouts as $lId => $lObj): ?>
                        <option value="<?= sanitize($lId) ?>" <?= $initialLayoutId === $lId ? 'selected' : '' ?>>
                            <?= sanitize($lObj->getName()) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="mb-4">
                <label for="editor-subject-input" class="admin-form-label mb-1 block">
                    <?= sanitize(__('mail_templates.subject')) ?>
                </label>
                <input type="text" id="editor-subject-input" class="admin-form-input w-full text-sm" placeholder="<?= sanitize(__('mail_templates.subject_placeholder')) ?>" aria-label="<?= sanitize(__('mail_templates.subject')) ?>">
            </div>

            <div class="mb-5">
                <label for="editor-preheader-input" class="admin-form-label mb-1 block">
                    <?= sanitize(__('mail_templates.preheader')) ?>
                </label>
                <textarea id="editor-preheader-input" class="admin-form-input w-full text-xs" rows="2" placeholder="<?= sanitize(__('mail_templates.preheader_placeholder')) ?>" aria-label="<?= sanitize(__('mail_templates.preheader')) ?>"></textarea>
            </div>

            <div class="border-t pt-3">
                <h4 class="m-0 mb-2 text-xs font-bold uppercase text-muted tracking-wider">
                    <?= sanitize(__('mail_templates.palette')) ?>
                </h4>

                <div class="mail-palette-list">
                    <?php foreach ($blocksCatalog as $bType => $bInfo): ?>
                        <div class="mail-palette-item" data-block-type="<?= sanitize($bType) ?>">
                            <div class="flex items-center gap-2">
                                <i class="fa-solid <?= sanitize($bInfo['icon']) ?> text-primary w-4 text-center"></i>
                                <div>
                                    <div class="text-sm font-semibold"><?= sanitize($bInfo['label']) ?></div>
                                </div>
                            </div>
                            <button type="button" class="btn-add-block" data-type="<?= sanitize($bType) ?>">
                                <i class="fa-solid fa-plus"></i>
                            </button>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="mail-editor-canvas">
            <div class="flex justify-between items-center mb-3 pb-2 border-b">
                <h4 class="m-0 text-xs font-bold uppercase text-muted tracking-wider">
                    <?= sanitize(__('mail_templates.canvas')) ?>
                </h4>
                <span id="canvas-block-count" class="text-xs text-muted"><?= sanitize(__('mail_templates.blocks_count', ['count' => 0])) ?></span>
            </div>

            <div id="canvas-blocks-list" class="flex-1 overflow-y-auto flex flex-col gap-2 pr-1">
            </div>
        </div>

        <div class="mail-editor-sidebar-right">
            <div class="flex border-b bg-surface-elevated">
                <button type="button" id="tab-inspector-btn" class="right-tab-btn active flex-1 p-2 font-semibold text-sm">
                    <i class="fa-solid fa-sliders mr-1"></i>
                    <span><?= sanitize(__('mail_templates.block_settings')) ?></span>
                </button>
                <button type="button" id="tab-preview-btn" class="right-tab-btn flex-1 p-2 font-semibold text-sm">
                    <i class="fa-solid fa-eye mr-1"></i>
                    <span><?= sanitize(__('mail_templates.preview')) ?></span>
                </button>
            </div>

            <div id="inspector-panel" class="flex-1 overflow-y-auto p-4">
                <div id="inspector-empty" class="text-center p-8 text-muted text-sm">
                    <i class="fa-solid fa-arrow-pointer text-2xl mb-3 block opacity-50"></i>
                    <?= sanitize(__('mail_templates.no_block_selected')) ?>
                </div>
                <div id="inspector-form" class="d-none">
                </div>
            </div>

            <div id="preview-panel" class="mail-preview-panel">
                <div class="flex justify-between items-center p-2 bg-surface-elevated border-b">
                    <div class="flex gap-1">
                        <button type="button" id="preview-device-desktop" class="admin-btn admin-btn--secondary admin-btn--sm" title="<?= sanitize(__('mail_templates.device_desktop')) ?>" aria-label="<?= sanitize(__('mail_templates.device_desktop')) ?>">
                            <i class="fa-solid fa-desktop"></i>
                        </button>
                        <button type="button" id="preview-device-mobile" class="admin-btn admin-btn--secondary admin-btn--sm" title="<?= sanitize(__('mail_templates.device_mobile')) ?>" aria-label="<?= sanitize(__('mail_templates.device_mobile')) ?>">
                            <i class="fa-solid fa-mobile-screen"></i>
                        </button>
                    </div>

                    <div class="flex gap-1">
                        <button type="button" id="preview-mode-html" class="admin-btn admin-btn--secondary admin-btn--sm text-xs">
                            <?= sanitize(__('mail_templates.view_html')) ?>
                        </button>
                        <button type="button" id="preview-mode-plain" class="admin-btn admin-btn--secondary admin-btn--sm text-xs">
                            <?= sanitize(__('mail_templates.view_plain_text')) ?>
                        </button>
                    </div>
                </div>

                <div id="preview-frame-container" class="mail-preview-frame-container">
                    <iframe id="preview-iframe" class="mail-preview-iframe"></iframe>
                    <pre id="preview-plain-text" class="mail-preview-plain-text"></pre>
                </div>
            </div>
        </div>
    </div>
</div>

<div id="mail-template-config-data" data-config="<?= htmlspecialchars(json_encode([
    'templateId' => (int)$template->id,
    'purpose' => $template->purpose,
    'layoutId' => $initialLayoutId,
    'currentLocale' => $currentLocale,
    'blocksCatalog' => $blocksCatalog,
    'subjectTranslations' => $initialSubjectTranslations,
    'preheaderTranslations' => $initialPreheaderTranslations,
    'documents' => $initialDocuments,
    'endpoints' => [
        'saveDraft' => route('admin.mail_templates.draft', ['id' => (string)$template->id]),
        'publish' => route('admin.mail_templates.publish', ['id' => (string)$template->id]),
        'preview' => route('admin.mail_templates.preview'),
        'sendTest' => route('admin.mail_templates.send_test'),
    ],
    'translations' => [
        'moveUp' => __('mail_templates.move_up'),
        'moveDown' => __('mail_templates.move_down'),
        'duplicate' => __('mail_templates.duplicate_block'),
        'delete' => __('mail_templates.remove_block'),
        'emptyCanvas' => __('mail_templates.empty_canvas'),
        'confirmPublish' => __('mail_templates.confirm_publish'),
        'recipientEmail' => __('mail_templates.recipient_email'),
        'sendTest' => __('mail_templates.send_test'),
        'cancel' => __('mail_templates.cancel'),
        'blocksCount' => __('mail_templates.blocks_count', ['count' => ':count']),
        'previewWarning' => __('mail_templates.preview_warning'),
        'error' => __('mail_templates.error'),
        'draftSaveFailed' => __('mail_templates.draft_save_failed'),
        'publish' => __('mail_templates.publish'),
        'publishError' => __('mail_templates.publish_error'),
        'sendFailed' => __('mail_templates.send_failed'),
        'newItem' => __('mail_templates.new_item'),
        'addItem' => __('mail_templates.add_item'),
    ],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8') ?>" hidden inert aria-hidden="true"></div>
<script src="/themes/default/assets/js/mail-template-editor.js" defer></script>
