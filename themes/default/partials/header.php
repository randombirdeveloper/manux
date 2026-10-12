<?php

declare(strict_types=1);

load_partial('head', get_defined_vars());

if (isset($shellModel) && $shellModel instanceof \App\View\ViewModels\ShellViewModel && !$shellModel->isShellNodeVisible('shell-header', 'shell-header-compact', 'header')) {
    return;
}

$currentUserId = current_user_id() ?? 0;
$currentUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
$currentUserAvatar = !empty($currentUserAvatar)
    ? (string)$currentUserAvatar
    : (function_exists('current_user_avatar') ? current_user_avatar($currentUserId) : \App\Http\Helpers\WebAuthHelper::getUserAvatar($currentUserId));
$userInitials = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$siteTitle = (string)($siteTitle ?? (defined('APP_NAME') ? APP_NAME : 'Manux'));
$siteName = (string)($siteName ?? $siteTitle);
$unreadNotificationsCount = (int)($unreadNotificationsCount ?? (function_exists('unread_notifications_count') ? unread_notifications_count($currentUserId) : 0));

$headerConfig = header_config();
$stickyClass = $headerConfig->isSticky() ? 'site-header--sticky' : '';
$skipText = (string)__('theme.skip_to_content');

$builderRenderer = function_exists('app') && app()->has(\App\View\PageBuilder\PageBuilderRenderer::class)
    ? app(\App\View\PageBuilder\PageBuilderRenderer::class)
    : new \App\View\PageBuilder\PageBuilderRenderer();
$customHeaderHtml = $builderRenderer->renderSavedSharedLayout('header', get_defined_vars());

if ($customHeaderHtml !== null && $customHeaderHtml !== '') {
    echo $customHeaderHtml;
} else {
    ?>
<a href="#main-content" class="skip-to-content sr-only">
    <?= sanitize($skipText) ?>
</a>
<?php
$impersonationMgr = new \App\Auth\ImpersonationManager();
    if ($impersonationMgr->isImpersonating()):
        $impersonatedName = $currentUsername !== '' ? $currentUsername : ('#' . $currentUserId);
        ?>
<div class="bg-gradient-to-r from-purple-700 to-indigo-800 text-white px-4 py-2.5 flex items-center justify-between shadow-lg text-xs font-semibold z-50 sticky top-0" role="alert">
    <div class="flex items-center gap-2">
        <i class="fa-solid fa-user-secret text-sm animate-pulse"></i>
        <span><?= sanitize(__('admin.modules.members.impersonation_banner', ['username' => $impersonatedName])) ?></span>
    </div>
    <form action="<?= route('impersonation.leave') ?>" method="POST" class="inline">
        <?= csrf_field() ?>
        <button type="submit" class="px-3 py-1 bg-white/20 hover:bg-white/30 text-white rounded font-bold transition-all border border-white/30 cursor-pointer">
            <i class="fa-solid fa-arrow-right-from-bracket mr-1"></i>
            <?= sanitize(__('admin.modules.members.leave_impersonation')) ?>
        </button>
    </form>
</div>
<?php endif; ?>
<header class="site-header <?= $stickyClass ?>" id="site-header" data-shell-section="shell-header">
    <?php load_partial('header-nav', get_defined_vars()); ?>
    <div id="mobile-search-bar" class="site-header__mobile-search-bar hidden" role="region" aria-label="<?= sanitize((string)__('theme.header.search_placeholder')) ?>">
        <form action="<?= sanitize(route('search.results')) ?>" method="get" class="site-header__mobile-search-form" role="search">
            <i class="fa-solid fa-magnifying-glass site-header__mobile-search-icon" aria-hidden="true"></i>
            <input type="search" name="q" id="mobile-search-input" class="site-header__mobile-search-input" placeholder="<?= sanitize((string)__('theme.header.search_placeholder')) ?>" autocomplete="off" />
            <button type="button" id="mobile-search-close" class="site-header__mobile-search-close" aria-label="<?= sanitize((string)__('search_engine.clear_search')) ?>">
                <i class="fa-solid fa-xmark"></i>
            </button>
        </form>
    </div>
    <?php if (empty($isThreadDetail)): ?>
        <?php load_partial('mini-header', get_defined_vars()); ?>
    <?php endif; ?>
    <?php load_partial('header-mobile-menu', get_defined_vars()); ?>
</header>
<?php
}
?>
