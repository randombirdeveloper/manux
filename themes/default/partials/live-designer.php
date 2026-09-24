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
$designerKeys = [
    'status_loading', 'status_saved', 'status_saving', 'status_conflict', 'status_save_error',
    'status_publishing', 'status_publish_error', 'conflict_title', 'conflict_text', 'conflict_resolve_btn',
    'publish_confirm_title', 'publish_confirm_text', 'publish_confirm_btn', 'cancel_btn', 'publish_note',
    'publish_success_title', 'publish_success_text', 'publish_error_title', 'publish_failed',
    'empty_nodes', 'empty_catalog', 'categories_load_error',
    'widget_hero', 'widget_blog_slider', 'widget_forum_overview', 'widget_category_list',
    'widget_announcement', 'widget_active_members', 'widget_leaderboard', 'widget_forum_stats',
    'widget_reply_editor', 'widget_thread_list', 'widget_post_list', 'widget_search_box', 'widget_category_header',
    'column_content', 'column_sidebar', 'section_main_content', 'canvas_drag_widget',
    'widget_custom_card', 'widget_custom_accordion', 'widget_custom_text', 'widget_custom_image',
    'widget_custom_button', 'widget_custom_link', 'widget_custom_alert', 'widget_custom_spacer',
    'widget_custom_divider', 'widget_custom_video', 'widget_custom_countdown', 'widget_custom_progress',
    'widget_custom_tabs', 'widget_custom_quote', 'widget_custom_embed', 'widget_custom_stats_grid',
    'widget_custom_cta', 'widget_custom_testimonial',
    'prop_title', 'prop_content', 'prop_image_url', 'prop_alt', 'prop_caption', 'prop_badge',
    'prop_variant', 'prop_url', 'prop_label', 'prop_icon', 'prop_description', 'prop_message',
    'prop_height', 'prop_style', 'prop_color', 'prop_src', 'prop_poster', 'prop_autoplay',
    'prop_expanded', 'prop_target', 'prop_width', 'prop_align', 'prop_link_url',
    'prop_target_date', 'prop_percent', 'prop_author', 'prop_role', 'prop_quote', 'prop_embed_url',
    'prop_button_text', 'prop_subtitle',
    'no_component_selected', 'editing_props_for', 'apply_props', 'delete_confirm',
    'dock_left_tooltip', 'dock_right_tooltip', 'section_header', 'section_main',
    'section_stats', 'section_footer', 'drag_section', 'drag_sidebar_item', 'drag_footer_col',
    'drag_sidebar_section', 'drag_link', 'drag_stat_card', 'drag_category', 'category_rename',
    'category_rename_success', 'category_move_success', 'category_move_confirm',
    'edit_translation', 'edit_translation_title', 'edit_translation_success',
    'edit_translation_placeholder', 'edit_translation_label', 'reset_translation',
    'subcategories', 'make_root_category', 'add_component_zone', 'quick_picker_title',
    'quick_picker_desc', 'component_added', 'category_reordered', 'add_to_canvas', 'catalog_hint',
    'delete_element_title', 'delete_element_text', 'delete_with_children_text',
    'element_hidden_hint', 'no_editable_props_hint', 'scope_shell', 'scope_page',
    'nav_reordered', 'list_reordered', 'toggle_visibility', 'delete_btn',
    'node_topbar', 'node_body_wrapper', 'node_header_nav', 'node_sidebar_menu',
    'node_footer_columns', 'node_shell_header', 'node_shell_footer', 'node_main_content',
    'node_header_brand', 'node_quick_search', 'node_header_user_menu',
    'tree_search_placeholder', 'tree_expand', 'tree_collapse', 'tree_child_count',
    'tree_hidden_item', 'tree_show_item', 'tree_hide_item', 'nav_link_item', 'social_link_item'
];
$designerI18n = [];
if (function_exists('__')) {
    $builderPrefix = 'builder.';
    foreach ($designerKeys as $k) {
        $designerI18n[$k] = (string)__($builderPrefix . $k, [], $currentLocale);
    }
}
$designerI18nJson = json_encode($designerI18n, JSON_UNESCAPED_UNICODE);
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
     data-preview-fragment-url="<?= function_exists('route') ? sanitize(route('api.v1.post.forum-design.preview-fragment'), 'url') : '/api/v1/forum-design/preview-fragment' ?>"
     data-categories-url="<?= sanitize(route('api.v1.get.categories'), 'url') ?><?= !empty($tenantId) ? '?tenant_id=' . urlencode((string)$tenantId) : '' ?>"
     data-translations-url="<?= function_exists('route') ? sanitize(route('api.v1.post.translations.overrides'), 'url') : '/api/v1/translations/overrides' ?>"
     data-csrf-token="<?= sanitize(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>"
     data-style-url="<?= sanitize(function_exists('theme_asset') ? theme_asset('css/live-designer.css', 'default') : '/themes/default/assets/css/live-designer.css', 'url') ?>"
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
            <button type="button" id="btn-tree-add-component" class="btn btn--sm btn--primary w-full mb-2 flex items-center justify-center gap-2">
                <i class="fa-solid fa-circle-plus"></i>
                <span><?= sanitize((string)__('builder.add_component_zone', [], '+ Yeni Bileşen Ekle')) ?></span>
            </button>
            <div class="pane-search mb-2">
                <input type="text" id="designer-tree-search" placeholder="<?= sanitize((string)__('builder.search_tree', [], 'Ağaçta ara...')) ?>" class="designer-input text-xs w-full">
            </div>
            <div id="designer-tree-container" class="designer-tree-root">
                <div class="designer-loading-skeleton"><?= sanitize((string)__('builder.tree_loading', [], 'Bileşen ağacı yükleniyor...')) ?></div>
            </div>
        </div>

        <div id="tab-pane-catalog" class="designer-pane hidden">
            <div class="mb-2">
                <?= render_status_card([
                    'variant' => 'info',
                    'icon' => 'fa-solid fa-cubes',
                    'message' => (string)__('builder.catalog_hint', [], 'Bileşenleri sayfaya eklemek için tıklayın veya sayfaya sürükleyin.'),
                    'compact' => true,
                ]) ?>
            </div>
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
