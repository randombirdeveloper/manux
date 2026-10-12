<?php

declare(strict_types=1);

use App\View\ViewModels\ShellViewModel;

$shellModel = $shellViewModel ?? new ShellViewModel(
    currentRoute: (string)($current_route_name ?? ($routeName ?? '')),
    navigation: is_array($navigation ?? null) ? $navigation : null,
    hasStatsRendered: !empty($has_stats_rendered),
    hideGlobalStats: (bool)($hideGlobalStats ?? false)
);

if ($shellModel->livePreviewData !== null):
    ?>
<div class="live-preview-banner sticky top-0 z-50 shadow-md">
    <div class="live-preview-banner__inner">
        <div class="live-preview-banner__info">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            <span><?= sanitize((string)__('builder.live_preview_active', ['id' => (string)$shellModel->livePreviewData['draft_id']])) ?></span>
        </div>
        <div class="live-preview-banner__actions">
            <a href="<?= sanitize(route('forum.index')) ?>" class="live-preview-banner__btn">
                <i class="fa-solid fa-xmark mr-1"></i>
                <?= sanitize((string)__('builder.live_preview_exit')) ?>
            </a>
        </div>
    </div>
</div>
<?php elseif ($shellModel->isPreviewMode): ?>
<div class="layout-preview-banner bg-gradient-to-r from-blue-500 to-indigo-500 text-white px-4 py-2 text-xs flex items-center justify-between sticky top-0 z-50 shadow-md">
    <div class="flex items-center gap-2 font-medium">
        <i class="fa-solid fa-eye"></i>
        <span><?= sanitize((string)__('theme.layout_selector.preview_mode_banner', ['mode' => $shellModel->isSidebarLayout ? (string)__('theme.layout_selector.sidebar_title') : (string)__('theme.layout_selector.classic_title')])) ?></span>
    </div>
    <div class="flex items-center gap-3">
        <a href="<?= route('admin.themes.layout') ?>" hx-boost="false" data-full-navigation="true" class="bg-white/20 hover:bg-white/30 text-white px-2.5 py-1 rounded no-underline font-semibold text-xs transition">
            <?= sanitize((string)__('theme.layout_selector.preview_apply_btn')) ?>
        </a>
        <a href="<?= route('admin.themes.layout.preview') ?>?action=exit" hx-boost="false" data-full-navigation="true" class="bg-black/20 hover:bg-black/30 text-white px-2.5 py-1 rounded no-underline font-semibold text-xs transition">
            <?= sanitize((string)__('theme.layout_selector.preview_exit_btn')) ?>
        </a>
    </div>
</div>
<?php
endif;

if ($shellModel->isSidebarLayout) {
    load_partial('header-compact', get_defined_vars());
    ?>
<div class="layout-sidebar" data-layout="sidebar" data-sidebar-state="<?= sanitize($shellModel->initialSidebarState) ?>" data-layout-version="<?= $shellModel->layoutVersion ?>">
    <div class="layout-sidebar__backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
    <?php load_partial('navigation-sidebar', get_defined_vars()); ?>
    <div class="layout-sidebar__content">
        <main class="site-main" id="main-content"
              data-shell-section="shell-main"
              data-navigation="<?= $shellModel->getNavigationJson() ?>"
              data-nav-home="<?= !empty($shellModel->pageNavigation['home']) ? 'true' : 'false' ?>"
              data-nav-search="<?= !empty($shellModel->pageNavigation['search']) ? 'true' : 'false' ?>"
              data-nav-create="<?= !empty($shellModel->pageNavigation['create']) ? 'true' : 'false' ?>"
              data-nav-notifications="<?= !empty($shellModel->pageNavigation['notifications']) ? 'true' : 'false' ?>"
              data-nav-profile="<?= !empty($shellModel->pageNavigation['profile']) ? 'true' : 'false' ?>"
              data-nav-thread="<?= !empty($shellModel->pageNavigation['thread']) ? 'true' : 'false' ?>">
            <?php load_content(); ?>
        </main>
        <?php if ($shellModel->shouldShowStats): ?>
            <div class="site-container layout-sidebar__info-widgets" data-shell-section="shell-stats">
                <?php load_partial('forum-statistics', get_defined_vars()); ?>
            </div>
        <?php endif; ?>
        <?php load_partial('theme-customizer', get_defined_vars()); ?>
        <?php load_partial('live-designer', get_defined_vars()); ?>
        <?php load_partial('mobile-bottom-bar', get_defined_vars()); ?>
        <?php load_partial('spotlight-modal', get_defined_vars()); ?>
        <?php load_partial('notification-drawer', get_defined_vars()); ?>
        <?php load_partial('guest-nickname-modal', get_defined_vars()); ?>
        <?php load_partial('user-hover-card', get_defined_vars()); ?>
        <?php load_partial('footer', get_defined_vars()); ?>
    </div>
</div>
<?php
} else {
    load_partial('header', get_defined_vars());
    ?>
<main class="site-main" id="main-content"
      data-shell-section="shell-main"
      data-navigation="<?= $shellModel->getNavigationJson() ?>"
      data-nav-home="<?= !empty($shellModel->pageNavigation['home']) ? 'true' : 'false' ?>"
      data-nav-search="<?= !empty($shellModel->pageNavigation['search']) ? 'true' : 'false' ?>"
      data-nav-create="<?= !empty($shellModel->pageNavigation['create']) ? 'true' : 'false' ?>"
      data-nav-notifications="<?= !empty($shellModel->pageNavigation['notifications']) ? 'true' : 'false' ?>"
      data-nav-profile="<?= !empty($shellModel->pageNavigation['profile']) ? 'true' : 'false' ?>"
      data-nav-thread="<?= !empty($shellModel->pageNavigation['thread']) ? 'true' : 'false' ?>">
    <?php load_content(); ?>
</main>
<?php if ($shellModel->shouldShowStats): ?>
    <div class="site-container layout-sidebar__info-widgets" data-shell-section="shell-stats">
        <?php load_partial('forum-statistics', get_defined_vars()); ?>
    </div>
<?php endif; ?>
<?php
    load_partial('theme-customizer', get_defined_vars());
    load_partial('live-designer', get_defined_vars());
    load_partial('mobile-bottom-bar', get_defined_vars());
    load_partial('spotlight-modal', get_defined_vars());
    load_partial('notification-drawer', get_defined_vars());
    load_partial('guest-nickname-modal', get_defined_vars());
    load_partial('user-hover-card', get_defined_vars());
    load_partial('footer', get_defined_vars());
}
