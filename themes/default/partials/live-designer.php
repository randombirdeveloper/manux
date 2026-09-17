<?php

declare(strict_types=1);

$forumShell = function_exists('app') && app()->has(\App\View\Shell\ForumShell::class)
    ? app(\App\View\Shell\ForumShell::class)
    : new \App\View\Shell\ForumShell();

$userId = isset($GLOBALS['_SESSION']['user_id']) ? (int)$GLOBALS['_SESSION']['user_id'] : 0;
$roleId = isset($GLOBALS['_SESSION']['role_id']) ? (int)$GLOBALS['_SESSION']['role_id'] : 0;

if (!$forumShell->canCustomize($userId, $roleId)) {
    return;
}

$canPublish = $forumShell->canPublish($userId, $roleId);
$canEditCategory = $forumShell->canEditCategory($userId, $roleId);
$tenantId = (string)($contextData['tenant_id'] ?? ($GLOBALS['_SESSION']['tenant_id'] ?? 'default'));
$themeName = function_exists('theme_name') ? theme_name() : 'default';
$activeVersion = $forumShell->getActiveVersion($tenantId, $themeName);
$designerI18nJson = json_encode(function_exists('__') ? [
    'status_loading' => __('builder.status_loading', [], 'Yükleniyor...'),
    'status_saved' => __('builder.status_saved', [], 'Kaydedildi'),
    'status_saving' => __('builder.status_saving', [], 'Kaydediliyor...'),
    'status_conflict' => __('builder.status_conflict', [], 'Çakışma (409)!'),
    'status_save_error' => __('builder.status_save_error', [], 'Kayıt Hatası'),
    'status_publishing' => __('builder.status_publishing', [], 'Yayınlanıyor...'),
    'status_publish_error' => __('builder.status_publish_error', [], 'Yayın Hatası'),
    'conflict_title' => __('builder.conflict_title', [], 'Sürüm Çakışması'),
    'conflict_text' => __('builder.conflict_text', [], 'Başka bir yönetici taslak üzerinde değişiklik yaptı. Lütfen sayfayı yenileyip güncel taslağı inceleyin.'),
    'publish_confirm_title' => __('builder.publish_confirm_title', [], 'Tasarımı Yayınla'),
    'publish_confirm_text' => __('builder.publish_confirm_text', [], 'Bu tasarımdaki tüm değişiklikler kaydedilecek ve tüm topluluğa anında uygulanacaktır. Emin misiniz?'),
    'publish_confirm_btn' => __('builder.publish_confirm_btn', [], 'Evet, Yayınla'),
    'cancel_btn' => __('builder.cancel_btn', [], 'İptal'),
    'publish_note' => __('builder.publish_note', [], 'Canlı düzenleyiciden yayınlandı'),
    'publish_success_title' => __('builder.publish_success_title', [], 'Yayınlandı!'),
    'publish_success_text' => __('builder.publish_success_text', [], 'Tasarım başarıyla yayınlandı. Sayfa güncelleniyor...'),
    'publish_error_title' => __('builder.publish_error_title', [], 'Yayınlama Hatası'),
    'publish_failed' => __('builder.publish_failed', [], 'Yayınlama başarısız'),
    'empty_nodes' => __('builder.empty_nodes', [], 'Henüz bileşen eklenmemiş.'),
    'empty_catalog' => __('builder.empty_catalog', [], 'Katalog boş.'),
    'categories_load_error' => __('builder.categories_load_error', [], 'Kategoriler yüklenemedi.'),
] : [], JSON_UNESCAPED_UNICODE);
?>

<?php
\App\View\Theme\StyleLoader::getInstance()->enqueue('live_designer_css');
?>

<button type="button"
        id="live-designer-toggle"
        data-live-designer-toggle
        aria-label="<?= sanitize((string)__('builder.live_designer_title', [], 'Tasarım Düzenleyicisi')) ?>"
        aria-expanded="false"
        aria-controls="live-designer-panel"
        title="<?= sanitize((string)__('builder.live_designer_title', [], 'Tasarım Düzenleyicisi')) ?>"
        class="live-designer-toggle">
    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
</button>

<div id="live-designer-panel"
     data-live-designer-panel
     data-tenant-id="<?= sanitize($tenantId) ?>"
     data-theme="<?= sanitize($themeName) ?>"
     data-active-version="<?= $activeVersion ?>"
     data-can-publish="<?= $canPublish ? 'true' : 'false' ?>"
     data-can-category="<?= $canEditCategory ? 'true' : 'false' ?>"
     data-catalog-url="<?= sanitize(route('api.v1.get.forum-design.catalog'), 'url') ?>"
     data-drafts-url="<?= sanitize(route('api.v1.get.forum-design.drafts'), 'url') ?>"
     data-categories-url="<?= sanitize(route('api.v1.get.categories'), 'url') ?>"
     data-i18n="<?= sanitize((string)$designerI18nJson) ?>"
     role="dialog"
     aria-modal="false"
     aria-labelledby="live-designer-title"
     class="live-designer-panel hidden">
    
    <div class="live-designer-panel__header">
        <div class="flex items-center gap-2">
            <i class="fa-solid fa-wand-magic-sparkles text-brand-500"></i>
            <h3 id="live-designer-title" class="live-designer-panel__title">
                <?= sanitize((string)__('builder.live_designer_title', [], 'Tasarım Düzenleyicisi')) ?>
            </h3>
        </div>
        <div class="flex items-center gap-2">
            <span id="designer-save-status" class="designer-status-badge text-xs" data-status="saved">
                <i class="fa-solid fa-circle-check text-emerald-500"></i>
                <span><?= sanitize((string)__('admin.common.saved', [], 'Kaydedildi')) ?></span>
            </span>
            <button type="button" data-live-designer-close aria-label="<?= sanitize((string)__('admin.common.close')) ?>" class="live-designer-panel__close">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>
    </div>

    <div class="live-designer-viewport-bar">
        <button type="button" class="viewport-btn active" data-viewport="desktop" title="<?= sanitize((string)__('builder.device_desktop_tooltip', [], 'Masaüstü (100%)')) ?>">
            <i class="fa-solid fa-desktop"></i>
        </button>
        <button type="button" class="viewport-btn" data-viewport="tablet" title="<?= sanitize((string)__('builder.device_tablet_tooltip', [], 'Tablet (768px)')) ?>">
            <i class="fa-solid fa-tablet-screen-button"></i>
        </button>
        <button type="button" class="viewport-btn" data-viewport="mobile" title="<?= sanitize((string)__('builder.device_mobile_tooltip', [], 'Mobil (390px)')) ?>">
            <i class="fa-solid fa-mobile-screen"></i>
        </button>
        <div class="designer-divider"></div>
        <button type="button" class="undo-btn" id="btn-designer-undo" title="<?= sanitize((string)__('builder.undo_tooltip', [], 'Geri Al (Ctrl+Z)')) ?>" disabled>
            <i class="fa-solid fa-rotate-left"></i>
        </button>
        <button type="button" class="redo-btn" id="btn-designer-redo" title="<?= sanitize((string)__('builder.redo_tooltip', [], 'Yinele (Ctrl+Y)')) ?>" disabled>
            <i class="fa-solid fa-rotate-right"></i>
        </button>
    </div>

    <div class="live-designer-tabs">
        <button type="button" class="designer-tab-btn active" data-tab="tree">
            <i class="fa-solid fa-layer-group"></i>
            <span><?= sanitize((string)__('builder.component_tree', [], 'Bileşen Ağacı')) ?></span>
        </button>
        <button type="button" class="designer-tab-btn" data-tab="catalog">
            <i class="fa-solid fa-cubes"></i>
            <span><?= sanitize((string)__('builder.catalog', [], 'Katalog')) ?></span>
        </button>
        <?php if ($canEditCategory): ?>
        <button type="button" class="designer-tab-btn" data-tab="categories">
            <i class="fa-solid fa-folder-tree"></i>
            <span><?= sanitize((string)__('builder.categories_title', [], 'Kategoriler')) ?></span>
        </button>
        <?php endif; ?>
        <button type="button" class="designer-tab-btn" data-tab="properties">
            <i class="fa-solid fa-sliders"></i>
            <span><?= sanitize((string)__('builder.properties', [], 'Özellikler')) ?></span>
        </button>
    </div>

    <div class="live-designer-tab-content">
        <div id="tab-pane-tree" class="designer-pane active">
            <div class="pane-search mb-2">
                <input type="text" id="designer-tree-search" placeholder="<?= sanitize((string)__('builder.search_tree', [], 'Ağaçta ara...')) ?>" class="designer-input text-xs w-full">
            </div>
            <div id="designer-tree-container" class="designer-tree-root">
                <div class="designer-loading-skeleton"><?= sanitize((string)__('builder.tree_loading', [], 'Bileşen ağacı yükleniyor...')) ?></div>
            </div>
        </div>

        <div id="tab-pane-catalog" class="designer-pane hidden">
            <div class="pane-search mb-2">
                <input type="text" id="designer-catalog-search" placeholder="<?= sanitize((string)__('builder.search_components', [], 'Bileşen ara...')) ?>" class="designer-input text-xs w-full">
            </div>
            <div id="designer-catalog-list" class="designer-catalog-grid">
            </div>
        </div>

        <?php if ($canEditCategory): ?>
        <div id="tab-pane-categories" class="designer-pane hidden">
            <div class="pane-help text-xs text-muted mb-2">
                <i class="fa-solid fa-circle-info"></i>
                <span><?= sanitize((string)__('builder.categories_drag_help', [], 'Kategorileri sürükleyerek üst-alt ilişkisini ve sırasını değiştirebilirsiniz.')) ?></span>
            </div>
            <div id="designer-category-tree" class="designer-category-root">
            </div>
        </div>
        <?php endif; ?>

        <div id="tab-pane-properties" class="designer-pane hidden">
            <div id="designer-properties-container">
                <p class="text-xs text-muted text-center p-4"><?= sanitize((string)__('builder.select_component', [], 'Düzenlemek için sayfadan veya ağaçtan bir bileşen seçin.')) ?></p>
            </div>
        </div>
    </div>

    <div class="live-designer-panel__footer">
        <div class="flex items-center justify-between w-full gap-2">
            <button type="button" id="btn-designer-preview" class="btn btn--sm btn--ghost flex-1">
                <i class="fa-solid fa-eye mr-1"></i>
                <span><?= sanitize((string)__('builder.preview', [], 'Önizle')) ?></span>
            </button>
            <?php if ($canPublish): ?>
            <button type="button" id="btn-designer-publish" class="btn btn--sm btn--primary flex-1">
                <i class="fa-solid fa-cloud-arrow-up mr-1"></i>
                <span><?= sanitize((string)__('builder.publish', [], 'Yayınla')) ?></span>
            </button>
            <?php else: ?>
            <button type="button" class="btn btn--sm btn--disabled flex-1" disabled title="<?= sanitize((string)__('builder.publish_no_permission_title', [], 'Yayınlama yetkiniz yok (theme.pagebuilder.publish)')) ?>">
                <i class="fa-solid fa-lock mr-1"></i>
                <span><?= sanitize((string)__('builder.publish_no_permission', [], 'Yayın Yetkisi Yok')) ?></span>
            </button>
            <?php endif; ?>
        </div>
    </div>
</div>
