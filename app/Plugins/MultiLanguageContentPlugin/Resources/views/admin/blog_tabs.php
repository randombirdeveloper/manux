<?php

declare(strict_types=1);

use App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService;

$service = new MultiLanguageContentService();
$languages = $service->getSupportedLanguages();

$revision = $revision ?? null;

$rawTitle = $revision ? (method_exists($revision, 'getRawTitle') ? $revision->getRawTitle() : $revision->getTitle()) : '';
$rawContent = $revision ? (method_exists($revision, 'getRawContent') ? $revision->getRawContent() : $revision->getContent()) : '';
$rawExcerpt = $revision ? (method_exists($revision, 'getRawExcerpt') ? $revision->getRawExcerpt() : ($revision->getExcerpt() ?? '')) : '';

$titles = $service->decodeTranslations($rawTitle);
$contents = $service->decodeTranslations($rawContent);
$excerpts = $service->decodeTranslations($rawExcerpt);

$defaultLocale = function_exists('current_locale') ? current_locale() : 'tr';
?>

<div class="blog-multi-lang-wrapper mb-4" id="blogMultiLangTabsContainer">
    <div class="flex items-center justify-between border-b border-dark-border/60 pb-3 mb-4">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-language text-brand-500 text-base"></i>
            <span class="text-sm font-bold text-dark-text"><?= sanitize(__('plugins.multi_lang_content.blog_tabs_title')) ?></span>
        </div>
        <div class="flex items-center gap-1 bg-dark-bg p-1 rounded-xl border border-dark-border/60" role="tablist">
            <?php foreach ($languages as $code => $lang): ?>
                <?php $isActive = ($code === $defaultLocale); ?>
                <button type="button"
                        role="tab"
                        aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                        data-blog-lang-tab="<?= sanitize((string)$code) ?>"
                        class="px-3 py-1 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 <?= $isActive ? 'bg-brand-600 text-white shadow-sm' : 'text-dark-muted hover:text-dark-text hover:bg-dark-surface' ?>">
                    <span class="uppercase text-[10px] font-bold"><?= sanitize((string)($lang['label'] ?? $code)) ?></span>
                    <span><?= sanitize((string)($lang['name'] ?? $code)) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php foreach ($languages as $code => $lang): ?>
        <?php
        $isActive = ($code === $defaultLocale);
        $valTitle = $titles[$code] ?? '';
        $valContent = $contents[$code] ?? '';
        $valExcerpt = $excerpts[$code] ?? '';
        ?>
        <div class="blog-lang-pane space-y-4 <?= $isActive ? '' : 'hidden' ?>"
             id="blog-pane-lang-<?= sanitize((string)$code) ?>"
             role="tabpanel"
             dir="<?= sanitize((string)($lang['direction'] ?? 'ltr')) ?>">
            <div class="blog-editor-title-wrap">
                <input type="text"
                       name="title[<?= sanitize((string)$code) ?>]"
                       value="<?= sanitize((string)$valTitle) ?>"
                       placeholder="<?= sanitize(__('blog.editor.title_placeholder')) ?> (<?= sanitize((string)($lang['name'] ?? $code)) ?>)"
                       class="blog-editor-title-input w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-3 text-sm text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner"
                       autocomplete="off"
                       <?= $code === $defaultLocale ? 'required' : '' ?> />
            </div>

            <div>
                <?= (new \App\View\Components\Forum\RichEditorComponent())->render([
                    'name' => 'content[' . sanitize((string)$code) . ']',
                    'id' => 'blogContentEditor_' . sanitize((string)$code),
                    'textarea_id' => 'article-content-' . sanitize((string)$code),
                    'value' => (string)$valContent,
                    'placeholder' => (string)__('blog.editor.content_placeholder') . ' (' . sanitize((string)($lang['name'] ?? $code)) . ')',
                    'min_height' => '420px',
                    'preview_url' => function_exists('route') ? route('api.v1.blog.preview') : '',
                    'upload_url' => function_exists('route') ? route('api.v1.blog.media.upload') : '',
                    'upload_role' => 'inline',
                    'allow_media' => true,
                    'allow_embeds' => true,
                    'allow_spoilers' => true,
                    'allow_tables' => true,
                    'allow_source_mode' => true,
                    'show_preview' => true,
                ]) ?>
            </div>

            <div class="blog-editor-excerpt-wrap">
                <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-1 flex items-center gap-2">
                    <?= sanitize(__('blog.editor.excerpt')) ?> (<?= sanitize((string)($lang['name'] ?? $code)) ?>)
                </label>
                <textarea name="excerpt[<?= sanitize((string)$code) ?>]"
                          rows="2"
                          placeholder="<?= sanitize(__('blog.editor.excerpt_placeholder')) ?>"
                          class="blog-form-textarea w-full bg-dark-bg border border-dark-border/60 rounded-xl p-3 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner"><?= sanitize((string)$valExcerpt) ?></textarea>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?= '<script>
(function() {
    const container = document.querySelector("#blogMultiLangTabsContainer");
    if (!container) return;

    const tabs = container.querySelectorAll("[data-blog-lang-tab]");
    const panes = container.querySelectorAll(".blog-lang-pane");

    tabs.forEach(function(tab) {
        tab.addEventListener("click", function(e) {
            e.preventDefault();
            const targetCode = tab.getAttribute("data-blog-lang-tab");

            tabs.forEach(function(t) {
                t.classList.remove("bg-brand-600", "text-white", "shadow-sm");
                t.classList.add("text-dark-muted", "hover:text-dark-text", "hover:bg-dark-surface");
                t.setAttribute("aria-selected", "false");
            });

            tab.classList.remove("text-dark-muted", "hover:text-dark-text", "hover:bg-dark-surface");
            tab.classList.add("bg-brand-600", "text-white", "shadow-sm");
            tab.setAttribute("aria-selected", "true");

            panes.forEach(function(pane) {
                if (pane.id === "blog-pane-lang-" + targetCode) {
                    pane.classList.remove("hidden");
                } else {
                    pane.classList.add("hidden");
                }
            });
        });
    });
})();
</script>' ?>
