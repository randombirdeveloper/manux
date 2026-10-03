<?php

declare(strict_types=1);

$themeResolver = function_exists('app') && app()->has(\App\Services\ThemeResolutionService::class)
    ? app(\App\Services\ThemeResolutionService::class)
    : new \App\Services\ThemeResolutionService();
$layoutContext = $layoutContext ?? $themeResolver->resolveLayoutContext();
$isSidebarLayout = $layoutContext->isSidebar();

$pageNavigation = $navigation ?? (class_exists(\App\View\TemplateEngine::class) ? \App\View\TemplateEngine::getShared('navigation', []) : []);
if (!is_array($pageNavigation)) {
    $pageNavigation = [];
}
$navDefaults = [
    'home' => false,
    'search' => false,
    'create' => false,
    'notifications' => false,
    'profile' => false,
    'thread' => false,
];
$pageNavigation = array_merge($navDefaults, $pageNavigation);

$forumShell = function_exists('app') && app()->has(\App\View\Shell\ForumShell::class)
    ? app(\App\View\Shell\ForumShell::class)
    : new \App\View\Shell\ForumShell();
$livePreviewData = $forumShell->getPreviewTokenData();

if ($livePreviewData !== null):
?>
<div class="live-preview-banner sticky top-0 z-50 shadow-md">
    <div class="live-preview-banner__inner">
        <div class="live-preview-banner__info">
            <i class="fa-solid fa-wand-magic-sparkles"></i>
            <span><?= sanitize((string)__('builder.live_preview_active', ['id' => (string)$livePreviewData['draft_id']], 'Canlı Tasarım Önizlemesi (Taslak #' . (string)$livePreviewData['draft_id'] . ')')) ?></span>
        </div>
        <div class="live-preview-banner__actions">
            <a href="<?= sanitize(route('forum.index')) ?>" class="live-preview-banner__btn">
                <i class="fa-solid fa-xmark mr-1"></i>
                <?= sanitize((string)__('builder.live_preview_exit', [], 'Önizlemeyi Kapat')) ?>
            </a>
        </div>
    </div>
</div>
<?php
elseif ($themeResolver->isPreviewMode()):
?>
<div class="layout-preview-banner bg-gradient-to-r from-blue-500 to-indigo-500 text-white px-4 py-2 text-xs flex items-center justify-between sticky top-0 z-50 shadow-md">
    <div class="flex items-center gap-2 font-medium">
        <i class="fa-solid fa-eye"></i>
        <span><?= sanitize((string)__('theme.layout_selector.preview_mode_banner', ['mode' => $isSidebarLayout ? (string)__('theme.layout_selector.sidebar_title') : (string)__('theme.layout_selector.classic_title')])) ?></span>
    </div>
    <div class="flex items-center gap-3">
        <a href="<?= route('admin.themes.layout') ?>" class="bg-white/20 hover:bg-white/30 text-white px-2.5 py-1 rounded no-underline font-semibold text-xs transition">
            <?= sanitize((string)__('theme.layout_selector.preview_apply_btn')) ?>
        </a>
        <a href="<?= route('admin.themes.layout.preview') ?>?action=exit" class="bg-black/20 hover:bg-black/30 text-white px-2.5 py-1 rounded no-underline font-semibold text-xs transition">
            <?= sanitize((string)__('theme.layout_selector.preview_exit_btn')) ?>
        </a>
    </div>
</div>
<?php
endif;

if ($isSidebarLayout) {
    $rawSidebarCookie = (string)($_COOKIE['sidebar_state'] ?? 'full');
    $initialSidebarState = in_array($rawSidebarCookie, ['full', 'icons', 'closed'], true) ? $rawSidebarCookie : 'full';
    load_partial('header-compact', get_defined_vars());
?>
<div class="layout-sidebar" data-layout="sidebar" data-sidebar-state="<?= sanitize($initialSidebarState) ?>" data-layout-version="<?= (int)$layoutContext->version ?>">
    <div class="layout-sidebar__backdrop" id="sidebar-backdrop" aria-hidden="true"></div>
    <?php load_partial('navigation-sidebar', get_defined_vars()); ?>
    <div class="layout-sidebar__content">
        <main class="site-main" id="main-content"
              data-shell-section="shell-main"
              data-navigation="<?= sanitize(json_encode($pageNavigation, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
              data-nav-home="<?= !empty($pageNavigation['home']) ? 'true' : 'false' ?>"
              data-nav-search="<?= !empty($pageNavigation['search']) ? 'true' : 'false' ?>"
              data-nav-create="<?= !empty($pageNavigation['create']) ? 'true' : 'false' ?>"
              data-nav-notifications="<?= !empty($pageNavigation['notifications']) ? 'true' : 'false' ?>"
              data-nav-profile="<?= !empty($pageNavigation['profile']) ? 'true' : 'false' ?>"
              data-nav-thread="<?= !empty($pageNavigation['thread']) ? 'true' : 'false' ?>">
            <?php load_content(); ?>
        </main>
        <?php
        $statsRendered = !empty($has_stats_rendered);
        $currentRoute = (string)($current_route_name ?? ($routeName ?? ''));
        $shouldShowStats = \App\Services\ForumStatsPolicy::shouldDisplay($currentRoute)
            && !$statsRendered
            && (!isset($hideGlobalStats) || !(bool)$hideGlobalStats)
            && (!isset($showGlobalStats) || (bool)$showGlobalStats);

        if ($shouldShowStats):
        ?>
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
      data-navigation="<?= sanitize(json_encode($pageNavigation, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) ?>"
      data-nav-home="<?= !empty($pageNavigation['home']) ? 'true' : 'false' ?>"
      data-nav-search="<?= !empty($pageNavigation['search']) ? 'true' : 'false' ?>"
      data-nav-create="<?= !empty($pageNavigation['create']) ? 'true' : 'false' ?>"
      data-nav-notifications="<?= !empty($pageNavigation['notifications']) ? 'true' : 'false' ?>"
      data-nav-profile="<?= !empty($pageNavigation['profile']) ? 'true' : 'false' ?>"
      data-nav-thread="<?= !empty($pageNavigation['thread']) ? 'true' : 'false' ?>">
    <?php load_content(); ?>
</main>
<?php
    $statsRendered = !empty($has_stats_rendered);
    $currentRoute = (string)($current_route_name ?? ($routeName ?? ''));
    $shouldShowStats = \App\Services\ForumStatsPolicy::shouldDisplay($currentRoute)
        && !$statsRendered
        && (!isset($hideGlobalStats) || !(bool)$hideGlobalStats)
        && (!isset($showGlobalStats) || (bool)$showGlobalStats);

    if ($shouldShowStats) {
?>
    <div class="site-container layout-sidebar__info-widgets" data-shell-section="shell-stats">
        <?php load_partial('forum-statistics', get_defined_vars()); ?>
    </div>
<?php
    }
    load_partial('theme-customizer', get_defined_vars());
    load_partial('live-designer', get_defined_vars());
    load_partial('mobile-bottom-bar', get_defined_vars());
    load_partial('spotlight-modal', get_defined_vars());
    load_partial('notification-drawer', get_defined_vars());
    load_partial('guest-nickname-modal', get_defined_vars());
    load_partial('user-hover-card', get_defined_vars());
    load_partial('footer', get_defined_vars());
}
