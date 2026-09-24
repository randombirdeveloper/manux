<?php

declare(strict_types=1);

use App\Plugins\MultiLanguageContentPlugin\Services\MultiLanguageContentService;

$service = new MultiLanguageContentService();
$languages = $service->getSupportedLanguages();
$isEdit = isset($category) && $category !== null;

$rawName = $isEdit ? ($category->name ?? '') : '';
$rawDesc = $isEdit ? ($category->description ?? '') : '';

$names = $service->decodeTranslations($rawName);
$descriptions = $service->decodeTranslations($rawDesc);

$defaultLocale = function_exists('current_locale') ? current_locale() : 'tr';
?>

<div class="col-span-full space-y-4" id="categoryMultiLangTabsContainer">
    <div class="flex items-center justify-between border-b border-dark-border/60 pb-2">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-language text-brand-500 text-sm"></i>
            <span class="text-xs font-bold text-dark-text uppercase tracking-wider"><?= sanitize(__('plugins.multi_lang_content.category_tabs_title')) ?></span>
        </div>
        <div class="flex items-center gap-1.5 bg-dark-bg p-1 rounded-xl border border-dark-border/60" role="tablist">
            <?php foreach ($languages as $code => $lang): ?>
                <?php $isActive = ($code === $defaultLocale); ?>
                <button type="button"
                        role="tab"
                        aria-selected="<?= $isActive ? 'true' : 'false' ?>"
                        data-lang-tab="<?= sanitize((string)$code) ?>"
                        class="px-3 py-1.5 rounded-lg text-xs font-semibold transition-all flex items-center gap-1.5 <?= $isActive ? 'bg-brand-600 text-white shadow-sm' : 'text-dark-muted hover:text-dark-text hover:bg-dark-surface' ?>">
                    <span class="uppercase text-[10px] font-bold"><?= sanitize((string)($lang['label'] ?? $code)) ?></span>
                    <span><?= sanitize((string)($lang['name'] ?? $code)) ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <?php foreach ($languages as $code => $lang): ?>
        <?php
        $isActive = ($code === $defaultLocale);
        $valName = $names[$code] ?? '';
        $valDesc = $descriptions[$code] ?? '';
        ?>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 category-lang-pane <?= $isActive ? '' : 'hidden' ?>"
             id="pane-lang-<?= sanitize((string)$code) ?>"
             role="tabpanel"
             dir="<?= sanitize((string)($lang['direction'] ?? 'ltr')) ?>">
            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                    <span><?= sanitize(__('admin.modules.categories.name')) ?> (<?= sanitize((string)($lang['name'] ?? $code)) ?>)</span>
                    <?php if ($code === $defaultLocale): ?>
                        <span class="text-rose-500">*</span>
                    <?php endif; ?>
                </label>
                <input type="text"
                       name="name[<?= sanitize((string)$code) ?>]"
                       value="<?= sanitize((string)$valName) ?>"
                       placeholder="<?= sanitize(__('admin.modules.categories.name_placeholder')) ?> (<?= sanitize((string)($lang['name'] ?? $code)) ?>)"
                       class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner"
                       <?= $code === $defaultLocale ? 'required' : '' ?>>
            </div>

            <div>
                <label class="block text-xs font-semibold uppercase tracking-wider text-dark-muted mb-2 flex items-center gap-2">
                    <span><?= sanitize(__('admin.modules.categories.description')) ?> (<?= sanitize((string)($lang['name'] ?? $code)) ?>)</span>
                </label>
                <input type="text"
                       name="description[<?= sanitize((string)$code) ?>]"
                       value="<?= sanitize((string)$valDesc) ?>"
                       placeholder="<?= sanitize(__('admin.modules.categories.description_placeholder')) ?>"
                       class="w-full bg-dark-bg border border-dark-border/60 rounded-xl px-4 py-2.5 text-xs text-dark-text placeholder:text-dark-muted focus:outline-none focus:border-brand-500 transition-colors shadow-inner">
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?= '<script>
(function() {
    const container = document.querySelector("#categoryMultiLangTabsContainer");
    if (!container) return;

    const tabs = container.querySelectorAll("[data-lang-tab]");
    const panes = container.querySelectorAll(".category-lang-pane");

    tabs.forEach(function(tab) {
        tab.addEventListener("click", function(e) {
            e.preventDefault();
            const targetCode = tab.getAttribute("data-lang-tab");

            tabs.forEach(function(t) {
                t.classList.remove("bg-brand-600", "text-white", "shadow-sm");
                t.classList.add("text-dark-muted", "hover:text-dark-text", "hover:bg-dark-surface");
                t.setAttribute("aria-selected", "false");
            });

            tab.classList.remove("text-dark-muted", "hover:text-dark-text", "hover:bg-dark-surface");
            tab.classList.add("bg-brand-600", "text-white", "shadow-sm");
            tab.setAttribute("aria-selected", "true");

            panes.forEach(function(pane) {
                if (pane.id === "pane-lang-" + targetCode) {
                    pane.classList.remove("hidden");
                } else {
                    pane.classList.add("hidden");
                }
            });
        });
    });
})();
</script>' ?>
