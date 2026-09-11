<?php

declare(strict_types=1);

$escape = static fn(mixed $value): string => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
?>
<div class="container--fluid p-4">
    <div class="flex justify--between items--center mb-4 card p-4 card--glass">
        <h1 class="text-2xl m-0"><?= $escape(__('builder.title')) ?> (<?= $escape($slug) ?>)</h1>
        <div class="flex gap--sm">
            <a href="<?= $escape(function_exists('route') ? route('forum.index') : site_url('/')) ?>" class="btn btn--ghost btn--sm" target="_blank" rel="noopener noreferrer"><?= $escape(__('builder.preview')) ?></a>
        </div>
    </div>
    <div id="page-builder-root"
         data-slug="<?= $escape($slug) ?>"
         data-components-url="<?= $escape($componentsUrl) ?>"
         data-layouts-url="<?= $escape($layoutsUrl) ?>"
         data-preview-url="<?= $escape($previewUrl) ?>"
         data-save-layout-url="<?= $escape($saveLayoutUrl) ?>"
         data-swal-success-title="<?= $escape(__('admin.common.success')) ?>"
         data-swal-success-text="<?= $escape(__('builder.layout_saved')) ?>"
         data-swal-error-title="<?= $escape(__('messages.error.title')) ?>"
         data-swal-input-url="<?= $escape(__('builder.editor.enter_url')) ?>"
         data-label-loading="<?= $escape(__('builder.loading')) ?>"
         data-label-components="<?= $escape(__('builder.components')) ?>"
         data-label-canvas="<?= $escape(__('builder.canvas')) ?>"
         data-label-save-layout="<?= $escape(__('builder.save_layout')) ?>"
         data-label-select-component="<?= $escape(__('builder.select_component')) ?>"
         data-label-empty-layout="<?= $escape(__('builder.empty_layout')) ?>"
         data-label-settings-suffix="<?= $escape(__('builder.settings_suffix')) ?>"
         data-label-bold="<?= $escape(__('builder.editor.bold')) ?>"
         data-label-italic="<?= $escape(__('builder.editor.italic')) ?>"
         data-label-underline="<?= $escape(__('builder.editor.underline')) ?>"
         data-label-strike="<?= $escape(__('builder.editor.strike')) ?>"
         data-label-heading-two="<?= $escape(__('builder.editor.heading_two')) ?>"
         data-label-heading-three="<?= $escape(__('builder.editor.heading_three')) ?>"
         data-label-paragraph="<?= $escape(__('builder.editor.paragraph')) ?>"
         data-label-unordered-list="<?= $escape(__('builder.editor.unordered_list')) ?>"
         data-label-ordered-list="<?= $escape(__('builder.editor.ordered_list')) ?>"
         data-label-quote="<?= $escape(__('builder.editor.quote')) ?>"
         data-label-code="<?= $escape(__('builder.editor.code')) ?>"
         data-label-link="<?= $escape(__('builder.editor.link')) ?>"
         data-label-clear="<?= $escape(__('builder.editor.clear')) ?>"></div>
</div>
<script type="module" src="<?= $escape(theme_asset('js/core/app.js', 'default')) ?>"></script>
