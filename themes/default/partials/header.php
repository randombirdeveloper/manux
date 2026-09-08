<?php

declare(strict_types=1);

load_partial('head', get_defined_vars());

$builderRenderer = function_exists('app') && app()->has(\App\View\PageBuilder\PageBuilderRenderer::class)
    ? app(\App\View\PageBuilder\PageBuilderRenderer::class)
    : new \App\View\PageBuilder\PageBuilderRenderer();
$customHeaderHtml = $builderRenderer->renderSavedSharedLayout('header', get_defined_vars());
if ($customHeaderHtml !== null && $customHeaderHtml !== '') {
    echo $customHeaderHtml;
    return;
}

$currentUserId = current_user_id() ?? 0;
$currentUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
$currentUserAvatar = (string)($_SESSION['avatar'] ?? ($_SESSION['user']['avatar'] ?? ''));
$userInitials = mb_strtoupper(mb_substr($currentUsername !== '' ? $currentUsername : 'M', 0, 2, 'UTF-8'), 'UTF-8');
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$currentUri = (string)($_SERVER['REQUEST_URI'] ?? '/');
$siteTitle = (string)($siteTitle ?? (defined('APP_NAME') ? APP_NAME : 'Manux'));
$siteName = (string)($siteName ?? $siteTitle);
$unreadNotificationsCount = (int)($unreadNotificationsCount ?? 0);

$headerConfig = header_config();
$stickyClass = $headerConfig->isSticky() ? 'sticky top-0 z-50' : 'relative z-20';
$skipText = (string)__('theme.skip_to_content');
?>
<a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:px-4 focus:py-2 focus:bg-brand-600 focus:text-white focus:rounded-lg focus:shadow-lg focus:outline-none focus:ring-2 focus:ring-white">
    <?= htmlspecialchars($skipText) ?>
</a>
<header class="site-header navbar header-navbar w-full bg-dark-surface/95 backdrop-blur-md border-b border-white/10 <?= $stickyClass ?> transition-all duration-200" id="site-header">
    <?php load_partial('header-nav', get_defined_vars()); ?>
    <?php load_partial('mini-header', get_defined_vars()); ?>
    <?php load_partial('header-mobile-menu', get_defined_vars()); ?>
</header>
<script src="<?= htmlspecialchars(asset('js/header.js')) ?>" defer></script>
