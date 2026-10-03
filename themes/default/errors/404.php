<?php

declare(strict_types=1);

$context = \App\View\Presenters\ErrorPagePresenter::buildContext(get_defined_vars());
extract($context, EXTR_SKIP);

$statusCode = 404;
$resolvedTitle = (string)($pageTitle ?? ($title ?? __('messages.not_found_404')));
$resolvedSubtitle = (string)($pageContent ?? ($message ?? __('errors.not_found_404_subtitle')));
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" data-theme="<?= sanitize($mode) ?>" data-theme-accent="<?= sanitize($accent) ?>" data-preview="false" data-anim-speed="<?= sanitize($animSpeed) ?>" data-overlay-opacity="<?= $overlayOpacity ?>" class="mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?> accent-<?= sanitize($accent) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= sanitize($resolvedTitle . ' — ' . $siteName) ?></title>
    <?php \App\View\Theme\StyleLoader::getInstance()->clear()->load(['outfit', 'fontawesome', 'error_page_css', 'admin_theme_bootstrap_js', 'error_page_js']); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="maintenance-body error-404-body mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?>">
    <div class="anime-bg-wall" id="anime-bg-wall" aria-hidden="true">
        <?php foreach ($tracks as $t): ?>
            <div class="anime-row"><div class="anime-row-track <?= $animSpeed !== 'off' ? $t['class'] : '' ?>">
                <?php foreach ($t['items'] as $p): ?>
                    <img src="<?= sanitize((string)$p) ?>" alt="" class="anime-poster-img" width="180" height="260" loading="eager" decoding="async" data-no-data-saver="true">
                <?php endforeach; ?>
            </div></div>
        <?php endforeach; ?>
    </div>
    <div class="anime-bg-overlay" aria-hidden="true"></div>
    <div class="ambient-glow" aria-hidden="true"></div>
    <canvas id="sakura-canvas" class="particles-canvas" aria-hidden="true"></canvas>

    <div class="site-wrapper">
        <header class="site-header">
            <div class="header-actions">
                <div class="lang-switcher" role="group" aria-label="<?= sanitize(__('theme.footer.language')) ?>">
                    <?php foreach (['tr' => 'TR', 'en' => 'EN', 'de' => 'DE'] as $lCode => $lLabel): ?>
                        <a href="?lang=<?= $lCode ?>" class="lang-btn <?= $currentLocale === $lCode ? 'active' : '' ?>"><?= $lLabel ?></a>
                    <?php endforeach; ?>
                </div>
                <button type="button" id="btn-sakura-toggle" class="sakura-toggle-btn active" title="<?= sanitize(__('maintenance.toggle_effects')) ?>" aria-label="<?= sanitize(__('maintenance.toggle_effects')) ?>" aria-pressed="true">
                    <span class="sakura-icon-wrap" aria-hidden="true">🌸</span><span class="sakura-label-text"><?= sanitize(__('maintenance.toggle_effects')) ?></span><span class="sakura-status-dot" aria-hidden="true"></span>
                </button>
                <button type="button" id="btn-open-customizer" class="sakura-toggle-btn" title="<?= sanitize(__('maintenance.appearance')) ?>" aria-label="<?= sanitize(__('maintenance.appearance')) ?>" data-theme-customizer-toggle>
                    <i class="fa-solid fa-palette" aria-hidden="true"></i><span><?= sanitize(__('maintenance.appearance')) ?></span>
                </button>
            </div>
        </header>

        <main id="main-content" role="main" class="error-page-wrapper">
            <section class="error-card-container glow-card">
                <div class="border-beam" aria-hidden="true"></div>
                <div class="border-beam-glow" aria-hidden="true"></div>
                <span class="error-hero-watermark" aria-hidden="true">404</span>
                <header class="error-card-header error-entrance error-entrance-delay-1">
                    <div class="error-card-brand">
                        <div class="error-card-brand-icon error-icon-pulse">
                            <i class="fa-solid fa-compass"></i>
                        </div>
                        <div class="error-card-brand-text">
                            <strong><?= sanitize($siteTitle) ?></strong>
                            <span><?= sanitize(__('admin.error_page.handler_tag')) ?></span>
                        </div>
                    </div>
                    <span class="error-status-badge error-status-badge--warning">
                        <span class="w-2 h-2 rounded-full bg-amber-500 animate-pulse"></span>
                        <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                        <span><?= sanitize(__('admin.error_page.status_server', ['status' => '404'])) ?></span>
                    </span>
                </header>

                <div class="error-summary-section error-entrance error-entrance-delay-2">
                    <div class="error-title-row">
                        <h1 class="error-title">
                            <i class="fa-solid fa-triangle-exclamation text-amber-500 mr-2" aria-hidden="true"></i>
                            <span><?= sanitize($resolvedTitle) ?></span>
                        </h1>
                        <span class="error-code-tag">
                            <i class="fa-solid fa-code text-[10px] text-primary mr-1" aria-hidden="true"></i>404
                        </span>
                    </div>

                    <div class="error-summary-box">
                        <div class="error-summary-box__content">
                            <div><?= nl2br(sanitize($resolvedSubtitle)) ?></div>
                        </div>
                    </div>
                </div>

                <div class="notfound-nav-grid error-entrance error-entrance-delay-3">
                    <a href="<?= sanitize($homeUrl) ?>" class="notfound-nav-card">
                        <div class="notfound-nav-icon-wrap" aria-hidden="true"><i class="fa-solid fa-house"></i></div>
                        <h3 class="notfound-nav-title"><?= sanitize(__('errors.nav_home_title')) ?></h3>
                        <p class="notfound-nav-desc"><?= sanitize(__('errors.nav_home_desc')) ?></p>
                    </a>
                    <a href="<?= sanitize($categoriesUrl) ?>" class="notfound-nav-card">
                        <div class="notfound-nav-icon-wrap notfound-nav-icon-secondary" aria-hidden="true"><i class="fa-solid fa-folder-tree"></i></div>
                        <h3 class="notfound-nav-title"><?= sanitize(__('errors.nav_categories_title')) ?></h3>
                        <p class="notfound-nav-desc"><?= sanitize(__('errors.nav_categories_desc')) ?></p>
                    </a>
                    <button type="button" data-error-action="back" class="notfound-nav-card">
                        <div class="notfound-nav-icon-wrap notfound-nav-icon-tertiary" aria-hidden="true"><i class="fa-solid fa-arrow-rotate-left"></i></div>
                        <h3 class="notfound-nav-title"><?= sanitize(__('errors.nav_back_title')) ?></h3>
                        <p class="notfound-nav-desc"><?= sanitize(__('errors.nav_back_desc')) ?></p>
                    </button>
                </div>

                <div class="notfound-search-section error-entrance error-entrance-delay-4">
                    <div class="notfound-search-label">
                        <i class="fa-solid fa-magnifying-glass text-primary mr-1.5" aria-hidden="true"></i>
                        <span><?= sanitize(__('errors.quick_search_title')) ?></span>
                    </div>
                    <form action="<?= sanitize($searchUrl) ?>" method="GET" class="notfound-search-form" role="search">
                        <i class="fa-solid fa-magnifying-glass notfound-search-icon" aria-hidden="true"></i>
                        <input type="search" name="q" class="notfound-search-input" placeholder="<?= sanitize(__('errors.quick_search_placeholder')) ?>" aria-label="<?= sanitize(__('errors.quick_search_title')) ?>" required>
                        <button type="submit" class="notfound-search-btn">
                            <span><?= sanitize(__('errors.quick_search_btn')) ?></span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        </button>
                    </form>
                </div>

                <div class="error-actions-grid error-entrance error-entrance-delay-5">
                    <button type="button" data-error-action="reload" class="btn btn--outline">
                        <i class="fa-solid fa-rotate-right text-primary mr-1"></i> <?= sanitize(__('admin.error_page.refresh')) ?>
                    </button>
                    <a href="<?= sanitize($homeUrl) ?>" class="btn btn--primary">
                        <i class="fa-solid fa-house mr-1"></i> <span><?= sanitize(__('admin.error_page.back_to_home')) ?></span>
                    </a>
                    <button type="button" data-error-action="back" class="btn btn--outline">
                        <i class="fa-solid fa-arrow-left text-primary mr-1"></i> <?= sanitize(__('admin.error_page.previous_page')) ?>
                    </button>
                </div>
            </section>
        </main>
        <footer class="site-footer"><p class="footer-copy">© <?= date('Y') ?> <?= sanitize($siteName) ?>. <?= sanitize(__('admin.error_page.handler_tag')) ?></p></footer>
    </div>

    <div id="appearance-drawer" class="appearance-drawer-backdrop hidden" aria-hidden="true" data-theme-customizer-panel>
        <div class="appearance-drawer-modal">
            <div class="appearance-drawer-header">
                <h3 class="appearance-drawer-title"><?= sanitize(__('maintenance.customizer_title')) ?></h3>
                <button type="button" id="btn-close-customizer" class="appearance-drawer-close" aria-label="<?= sanitize(__('maintenance.close')) ?>" data-theme-customizer-close>✕</button>
            </div>
            <div class="appearance-section">
                <label class="appearance-section-label"><?= sanitize(__('maintenance.theme_mode')) ?></label>
                <div class="mode-buttons-grid">
                    <?php foreach ($modeOptions as $mKey => $mOpt): ?>
                        <button type="button" data-mode-select="<?= $mKey ?>" data-theme-mode="<?= $mKey ?>" class="btn-m-action btn-m-secondary <?= $mode === $mKey ? 'active' : '' ?>"><i class="fa-solid <?= $mOpt['icon'] ?> mr-1"></i> <?= sanitize($mOpt['lbl']) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="appearance-section">
                <label class="appearance-section-label"><?= sanitize(__('maintenance.accent_color')) ?></label>
                <div class="accent-buttons-row">
                    <?php foreach ($accentOptions as $aKey => $aLabel): ?>
                        <button type="button" data-accent-select="<?= $aKey ?>" data-theme-accent="<?= $aKey ?>" title="<?= sanitize($aLabel) ?>" aria-label="<?= sanitize($aLabel) ?>" class="accent-btn accent-btn-<?= $aKey ?> <?= $accent === $aKey ? 'active' : '' ?>"><i class="fa-solid fa-check accent-check-icon check-icon" aria-hidden="true"></i></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="appearance-section">
                <div class="drawer-section-header">
                    <label class="appearance-section-label" for="bg-mode-slider"><?= sanitize(__('maintenance.bg_mode')) ?></label>
                    <span class="drawer-mode-badge" id="bg-mode-badge"><?= sanitize(__('maintenance.bg_modes.auto')) ?></span>
                </div>
                <div class="perf-slider-wrapper">
                    <div class="perf-slider-container">
                        <div class="perf-slider-track-wrap">
                            <div class="perf-slider-track-bg"></div>
                            <div class="perf-slider-track-fill" id="bg-mode-track-fill"></div>
                            <input type="range" min="0" max="3" step="1" value="0" id="bg-mode-slider" class="perf-slider" aria-label="<?= sanitize(__('maintenance.bg_mode')) ?>">
                        </div>
                        <div class="perf-slider-ticks" role="tablist">
                            <?php foreach (['auto', 'scrolling', 'static', 'solid'] as $bIdx => $bKey): ?>
                                <button type="button" class="perf-slider-tick <?= $bIdx === 0 ? 'active' : '' ?>" data-bg-idx="<?= $bIdx ?>" data-bg-key="<?= $bKey ?>" title="<?= sanitize($bgModeOptions[$bKey] ?? $bKey) ?>">
                                    <span class="perf-slider-tick__dot"></span>
                                    <span class="perf-slider-tick__label"><?= sanitize($bgModeOptions[$bKey] ?? $bKey) ?></span>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <?php if ($dataSaverAttached): ?>
                <div class="appearance-section">
                    <div class="drawer-section-header">
                        <label class="appearance-section-label" for="datasaver-slider"><?= sanitize(__('maintenance.data_saver_title')) ?></label>
                        <span class="drawer-mode-badge" id="datasaver-badge"><?= sanitize(__('maintenance.data_saver_levels.off')) ?></span>
                    </div>
                    <div class="perf-slider-wrapper" id="datasaver-track-wrap">
                        <div class="perf-slider-container">
                            <div class="perf-slider-track-wrap">
                                <div class="perf-slider-track-bg"></div>
                                <div class="perf-slider-track-fill" id="datasaver-track-fill"></div>
                                <input type="range" min="0" max="3" step="1" value="0" id="datasaver-slider" class="perf-slider" aria-label="<?= sanitize(__('maintenance.data_saver_title')) ?>">
                            </div>
                            <div class="perf-slider-ticks" role="tablist">
                                <?php foreach (['off', 'low', 'medium', 'high'] as $dIdx => $dKey): ?>
                                    <button type="button" class="perf-slider-tick <?= $dIdx === 0 ? 'active' : '' ?>" data-ds-idx="<?= $dIdx ?>" data-ds-key="<?= $dKey ?>" title="<?= sanitize($dataSaverLevels[$dKey] ?? $dKey) ?>">
                                        <span class="perf-slider-tick__dot"></span>
                                        <span class="perf-slider-tick__label"><?= sanitize($dataSaverLevels[$dKey] ?? $dKey) ?></span>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                    <div class="data-saver-auto-footer">
                        <label class="custom-checkbox-label" for="datasaver-auto-check">
                            <input type="checkbox" id="datasaver-auto-check" class="custom-checkbox-input">
                            <span class="custom-checkbox-box" aria-hidden="true"><svg class="custom-check-icon" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                            <span class="custom-checkbox-text"><?= sanitize(__('maintenance.data_saver_levels.auto')) ?></span>
                        </label>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
