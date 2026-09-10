<?php

declare(strict_types=1);

load_partial('head', get_defined_vars());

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
    <?= htmlspecialchars($skipText) ?>
</a>
<header class="site-header <?= $stickyClass ?>" id="site-header">
    <?php load_partial('header-nav', get_defined_vars()); ?>
    <?php load_partial('mini-header', get_defined_vars()); ?>
    <?php load_partial('header-mobile-menu', get_defined_vars()); ?>
</header>
<?php
}
?>
<script src="<?= htmlspecialchars(theme_asset('js/header.js')) ?>" defer></script>
