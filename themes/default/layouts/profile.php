<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueueProfile()->enqueue('user_settings_js');

$currentUserId = (int)(current_user_id() ?? ($_SESSION['user_id'] ?? 0));
$currentUsername = (string)($_SESSION['username'] ?? ($_SESSION['user']['username'] ?? ''));
$activeTab = (string)($activeTab ?? ($activeProfileNav ?? ''));
$pageTitle = (string)($title ?? ($pageTitle ?? __('theme.profile_nav.title')));

$breadcrumbs = $breadcrumbs ?? [
    [
        'label' => (string)__('theme.breadcrumbs.home'),
        'url' => route('forum.index'),
        'active' => false,
    ],
    [
        'label' => (string)__('theme.profile_nav.title'),
        'url' => route('user.settings.general'),
        'active' => false,
    ],
    [
        'label' => $pageTitle,
        'url' => '',
        'active' => true,
    ],
];

ob_start();
?>
<div class="site-container py-6 sm:py-8">
    <div class="profile-breadcrumbs mb-6">
        <?php load_partial('breadcrumbs', ['breadcrumbs' => $breadcrumbs]); ?>
    </div>
    <div class="profile-layout grid grid-cols-1 lg:grid-cols-4 gap-6 items-start">
        <div class="lg:col-span-1">
            <?php load_partial('profile-sidebar', get_defined_vars()); ?>
        </div>
        <div class="lg:col-span-3 min-w-0 profile-main-content">
            <?php load_content(); ?>
        </div>
    </div>
</div>
<?php
$profileLayoutContent = (string)ob_get_clean();

$themeMgr = $themeManager ?? (function_exists('app') && app()->has(\App\View\ThemeManager::class) ? app(\App\View\ThemeManager::class) : new \App\View\ThemeManager());
$mainLayoutPath = $themeMgr->resolveTemplate('layouts/main');
\App\Core\FileLoader::include($mainLayoutPath, array_merge(get_defined_vars(), ['content' => $profileLayoutContent]));
