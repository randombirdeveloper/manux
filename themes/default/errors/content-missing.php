<?php

declare(strict_types=1);

$currentUserId = current_user_id() ?? 0;
$title = $title ?? $pageTitle ?? __('messages.not_found_404');
$message = $message ?? $pageContent ?? __('messages.content_missing_desc');
$contentType = $contentType ?? 'content';

$requestUri = $_SERVER['REQUEST_URI'] ?? '';
$returnTo = $requestUri !== '' ? $requestUri : (function_exists('route') ? route('forum.index') : '/');
$loginUrl = function_exists('route') ? route('login') . '?return_to=' . urlencode($returnTo) : '/login';
$registerUrl = function_exists('route') ? route('register') : '/register';
$homeUrl = function_exists('route') ? route('forum.index') : '/';
$topicsUrl = function_exists('route') ? route('threads.index') : '/threads';
$categoriesUrl = function_exists('route') ? route('categories.index') : '/categories';
$searchUrl = function_exists('route') ? route('search.results') : '/search';
?>
<div class="site-container">
    <?php if (file_exists(\App\Core\Path::themePartial('default', 'breadcrumbs.php'))): ?>
        <?php \App\Core\FileLoader::include(\App\Core\Path::themePartial('default', 'breadcrumbs.php'), get_defined_vars()); ?>
    <?php endif; ?>

    <div class="content-missing-wrapper">
        <div class="content-missing-card">
            <div class="content-missing-icon-wrap" aria-hidden="true">
                <?php if ($contentType === 'thread'): ?>
                    <i class="fa-solid fa-file-circle-question"></i>
                <?php elseif ($contentType === 'category'): ?>
                    <i class="fa-solid fa-folder-open"></i>
                <?php elseif ($contentType === 'blog'): ?>
                    <i class="fa-solid fa-newspaper"></i>
                <?php else: ?>
                    <i class="fa-solid fa-compass-slash"></i>
                <?php endif; ?>
            </div>

            <h1 class="content-missing-title">
                <?= sanitize($title) ?>
            </h1>

            <p class="content-missing-desc">
                <?= sanitize($message) ?>
            </p>

            <?php if ($currentUserId <= 0): ?>
                <div class="content-missing-auth-banner">
                    <div class="content-missing-auth-icon">
                        <i class="fa-solid fa-circle-info"></i>
                    </div>
                    <div class="content-missing-auth-text">
                        <strong><?= sanitize(__('auth.login')) ?></strong>
                        <span><?= sanitize(__('auth.forbidden')) ?></span>
                    </div>
                </div>

                <div class="content-missing-auth-actions">
                    <a href="<?= sanitize($loginUrl) ?>" class="btn btn--primary">
                        <i class="fa-solid fa-right-to-bracket mr-1.5"></i>
                        <span><?= sanitize(__('auth.login_submit')) ?></span>
                    </a>
                    <a href="<?= sanitize($registerUrl) ?>" class="btn btn--secondary">
                        <i class="fa-solid fa-user-plus mr-1.5"></i>
                        <span><?= sanitize(__('auth.register_submit')) ?></span>
                    </a>
                </div>
            <?php endif; ?>

            <div class="content-missing-search-section">
                <div class="content-missing-search-label">
                    <i class="fa-solid fa-magnifying-glass text-primary" aria-hidden="true"></i>
                    <span><?= sanitize(__('errors.quick_search_title')) ?></span>
                </div>
                <div id="content-missing-search-feedback" class="content-missing-search-feedback hidden">
                    <?= render_status_card([
                        'variant' => 'warning',
                        'icon' => 'fa-solid fa-triangle-exclamation',
                        'message' => (string)__('search_engine.empty_query_warning'),
                        'compact' => true,
                    ]) ?>
                </div>
                <form action="<?= sanitize($searchUrl) ?>" method="GET" class="content-missing-search-form" role="search" novalidate>
                    <i class="fa-solid fa-magnifying-glass content-missing-search-icon" aria-hidden="true"></i>
                    <input type="search" name="q" class="content-missing-search-input" placeholder="<?= sanitize(__('errors.quick_search_placeholder')) ?>" aria-label="<?= sanitize(__('errors.quick_search_title')) ?>" autocomplete="off" />
                    <button type="submit" class="content-missing-search-btn">
                        <span><?= sanitize(__('errors.quick_search_btn')) ?></span>
                    </button>
                </form>
            </div>

            <div class="content-missing-nav-grid">
                <a href="<?= sanitize($homeUrl) ?>" class="content-missing-nav-card">
                    <div class="content-missing-nav-icon-wrap" aria-hidden="true">
                        <i class="fa-solid fa-house"></i>
                    </div>
                    <h3 class="content-missing-nav-title"><?= sanitize(__('errors.nav_home_title')) ?></h3>
                    <p class="content-missing-nav-desc"><?= sanitize(__('errors.nav_home_desc')) ?></p>
                </a>

                <a href="<?= sanitize($categoriesUrl) ?>" class="content-missing-nav-card">
                    <div class="content-missing-nav-icon-wrap content-missing-nav-icon-secondary" aria-hidden="true">
                        <i class="fa-solid fa-folder-tree"></i>
                    </div>
                    <h3 class="content-missing-nav-title"><?= sanitize(__('errors.nav_categories_title')) ?></h3>
                    <p class="content-missing-nav-desc"><?= sanitize(__('errors.nav_categories_desc')) ?></p>
                </a>

                <button type="button" class="content-missing-nav-card" data-error-action="back">
                    <div class="content-missing-nav-icon-wrap content-missing-nav-icon-tertiary" aria-hidden="true">
                        <i class="fa-solid fa-arrow-rotate-left"></i>
                    </div>
                    <h3 class="content-missing-nav-title"><?= sanitize(__('errors.nav_back_title')) ?></h3>
                    <p class="content-missing-nav-desc"><?= sanitize(__('errors.nav_back_desc')) ?></p>
                </button>
            </div>
        </div>
    </div>
</div>
