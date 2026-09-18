<?php

declare(strict_types=1);

$forumShell = function_exists('app') && app()->has(\App\View\Shell\ForumShell::class)
    ? app(\App\View\Shell\ForumShell::class)
    : new \App\View\Shell\ForumShell();

$session = $_SESSION ?? ($GLOBALS['_SESSION'] ?? []);
$currentLocale = (string)($_GET['lang'] ?? ($session['locale'] ?? 'tr'));
$userId = (int)($session['user_id'] ?? ($session['user']['id'] ?? ($session['auth_user_id'] ?? (function_exists('current_user_id') ? current_user_id() : 0))));
$roleId = (int)($session['role_id'] ?? ($session['user']['role_id'] ?? 0));

if (!$forumShell->canCustomize($userId, $roleId)) {
    return;
}

$canPublish = $forumShell->canPublish($userId, $roleId);
$canEditCategory = $forumShell->canEditCategory($userId, $roleId);
$tenantId = (string)($contextData['tenant_id'] ?? ($session['tenant_id'] ?? 'default'));
$themeName = function_exists('theme_name') ? theme_name() : 'default';
$activeVersion = $forumShell->getActiveVersion($tenantId, $themeName);
$designerI18nJson = json_encode(function_exists('__') ? [
    'status_loading' => __('builder.status_loading', [], $currentLocale),
    'status_saved' => __('builder.status_saved', [], $currentLocale),
    'status_saving' => __('builder.status_saving', [], $currentLocale),
    'status_conflict' => __('builder.status_conflict', [], $currentLocale),
    'status_save_error' => __('builder.status_save_error', [], $currentLocale),
    'status_publishing' => __('builder.status_publishing', [], $currentLocale),
    'status_publish_error' => __('builder.status_publish_error', [], $currentLocale),
    'conflict_title' => __('builder.conflict_title', [], $currentLocale),
    'conflict_text' => __('builder.conflict_text', [], $currentLocale),
    'publish_confirm_title' => __('builder.publish_confirm_title', [], $currentLocale),
    'publish_confirm_text' => __('builder.publish_confirm_text', [], $currentLocale),
    'publish_confirm_btn' => __('builder.publish_confirm_btn', [], $currentLocale),
    'cancel_btn' => __('builder.cancel_btn', [], $currentLocale),
    'publish_note' => __('builder.publish_note', [], $currentLocale),
    'publish_success_title' => __('builder.publish_success_title', [], $currentLocale),
    'publish_success_text' => __('builder.publish_success_text', [], $currentLocale),
    'publish_error_title' => __('builder.publish_error_title', [], $currentLocale),
    'publish_failed' => __('builder.publish_failed', [], $currentLocale),
    'empty_nodes' => __('builder.empty_nodes', [], $currentLocale),
    'empty_catalog' => __('builder.empty_catalog', [], $currentLocale),
    'categories_load_error' => __('builder.categories_load_error', [], $currentLocale),
    'widget_hero' => __('builder.widget_hero', [], $currentLocale),
    'widget_blog_slider' => __('builder.widget_blog_slider', [], $currentLocale),
    'widget_forum_overview' => __('builder.widget_forum_overview', [], $currentLocale),
    'widget_category_list' => __('builder.widget_category_list', [], $currentLocale),
    'widget_announcement' => __('builder.widget_announcement', [], $currentLocale),
    'widget_active_members' => __('builder.widget_active_members', [], $currentLocale),
    'widget_leaderboard' => __('builder.widget_leaderboard', [], $currentLocale),
    'widget_forum_stats' => __('builder.widget_forum_stats', [], $currentLocale),
    'column_content' => __('builder.column_content', [], $currentLocale),
    'column_sidebar' => __('builder.column_sidebar', [], $currentLocale),
    'section_main_content' => __('builder.section_main_content', [], $currentLocale),
    'canvas_drag_widget' => __('builder.canvas_drag_widget', [], $currentLocale),
    'widget_custom_card' => __('builder.widget_custom_card', [], $currentLocale),
    'widget_custom_accordion' => __('builder.widget_custom_accordion', [], $currentLocale),
    'widget_custom_text' => __('builder.widget_custom_text', [], $currentLocale),
    'widget_custom_image' => __('builder.widget_custom_image', [], $currentLocale),
    'widget_custom_button' => __('builder.widget_custom_button', [], $currentLocale),
    'widget_custom_link' => __('builder.widget_custom_link', [], $currentLocale),
    'widget_custom_alert' => __('builder.widget_custom_alert', [], $currentLocale),
    'widget_custom_spacer' => __('builder.widget_custom_spacer', [], $currentLocale),
    'widget_custom_divider' => __('builder.widget_custom_divider', [], $currentLocale),
    'widget_custom_video' => __('builder.widget_custom_video', [], $currentLocale),
    'prop_title' => __('builder.prop_title', [], $currentLocale),
    'prop_content' => __('builder.prop_content', [], $currentLocale),
    'prop_image_url' => __('builder.prop_image_url', [], $currentLocale),
    'prop_alt' => __('builder.prop_alt', [], $currentLocale),
    'prop_caption' => __('builder.prop_caption', [], $currentLocale),
    'prop_badge' => __('builder.prop_badge', [], $currentLocale),
    'prop_variant' => __('builder.prop_variant', [], $currentLocale),
    'prop_url' => __('builder.prop_url', [], $currentLocale),
    'prop_label' => __('builder.prop_label', [], $currentLocale),
    'prop_icon' => __('builder.prop_icon', [], $currentLocale),
    'prop_description' => __('builder.prop_description', [], $currentLocale),
    'prop_message' => __('builder.prop_message', [], $currentLocale),
    'prop_height' => __('builder.prop_height', [], $currentLocale),
    'prop_style' => __('builder.prop_style', [], $currentLocale),
    'prop_color' => __('builder.prop_color', [], $currentLocale),
    'prop_src' => __('builder.prop_src', [], $currentLocale),
    'prop_poster' => __('builder.prop_poster', [], $currentLocale),
    'prop_autoplay' => __('builder.prop_autoplay', [], $currentLocale),
    'prop_expanded' => __('builder.prop_expanded', [], $currentLocale),
    'prop_target' => __('builder.prop_target', [], $currentLocale),
    'prop_width' => __('builder.prop_width', [], $currentLocale),
    'prop_align' => __('builder.prop_align', [], $currentLocale),
    'prop_link_url' => __('builder.prop_link_url', [], $currentLocale),
    'no_component_selected' => __('builder.no_component_selected', [], $currentLocale),
    'editing_props_for' => __('builder.editing_props_for', [], $currentLocale),
    'apply_props' => __('builder.apply_props', [], $currentLocale),
    'delete_confirm' => __('builder.delete_confirm', [], $currentLocale),
    'dock_left_tooltip' => __('builder.dock_left_tooltip', [], $currentLocale),
    'dock_right_tooltip' => __('builder.dock_right_tooltip', [], $currentLocale),
    'section_header' => __('builder.section_header', [], $currentLocale),
    'section_main' => __('builder.section_main', [], $currentLocale),
    'section_stats' => __('builder.section_stats', [], $currentLocale),
    'section_footer' => __('builder.section_footer', [], $currentLocale),
    'drag_section' => __('builder.drag_section', [], $currentLocale),
    'drag_sidebar_item' => __('builder.drag_sidebar_item', [], $currentLocale),
    'drag_footer_col' => __('builder.drag_footer_col', [], $currentLocale),
    'drag_sidebar_section' => __('builder.drag_sidebar_section', [], $currentLocale),
    'drag_link' => __('builder.drag_link', [], $currentLocale),
] : [], JSON_UNESCAPED_UNICODE);
?>

<button type="button"
        id="live-designer-toggle"
        data-live-designer-toggle
        aria-label="<?= sanitize((string)__('builder.open_live_designer', [], $currentLocale)) ?>"
        aria-expanded="false"
        aria-controls="live-designer-panel"
        title="<?= sanitize((string)__('builder.open_live_designer', [], $currentLocale)) ?>"
        class="live-designer-toggle">
    <i class="fa-solid fa-wand-magic-sparkles" aria-hidden="true"></i>
    <span class="live-designer-toggle__tooltip"><?= sanitize((string)__('builder.open_live_designer', [], $currentLocale)) ?></span>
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
        <div class="live-designer-panel__header-left">
            <div class="live-designer-panel__brand">
                <i class="fa-solid fa-wand-magic-sparkles live-designer-panel__brand-icon"></i>
                <h3 id="live-designer-title" class="live-designer-panel__title">
                    <?= sanitize((string)__('builder.live_designer_title', [], 'Tasarım Düzenleyicisi')) ?>
                </h3>
            </div>
        </div>
        <div class="live-designer-panel__header-right">
            <span id="designer-save-status" class="designer-status-badge" data-status="saved">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= sanitize((string)__('admin.common.saved', [], 'Kaydedildi')) ?></span>
            </span>
            <button type="button" id="btn-designer-dock" data-live-designer-dock aria-label="<?= sanitize((string)__('builder.dock_right_tooltip', [], $currentLocale)) ?>" title="<?= sanitize((string)__('builder.dock_right_tooltip', [], $currentLocale)) ?>" class="live-designer-panel__dock">
                <i class="fa-solid fa-arrows-left-right"></i>
            </button>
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
            <div class="mb-2">
                <?= render_status_card([
                    'variant' => 'info',
                    'icon' => 'fa-solid fa-circle-info',
                    'message' => (string)__('builder.categories_drag_help', [], 'Kategorileri sürükleyerek üst-alt ilişkisini ve sırasını değiştirebilirsiniz.'),
                    'compact' => true,
                ]) ?>
            </div>
            <div id="designer-category-tree" class="designer-category-root">
            </div>
        </div>
        <?php endif; ?>

        <div id="tab-pane-properties" class="designer-pane hidden">
            <div id="designer-properties-container">
                <?= render_status_card([
                    'variant' => 'neutral',
                    'icon' => 'fa-solid fa-arrow-pointer',
                    'message' => (string)__('builder.select_component', [], 'Düzenlemek için sayfadan veya ağaçtan bir bileşen seçin.'),
                    'compact' => true,
                ]) ?>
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
