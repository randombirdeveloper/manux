<?php

declare(strict_types=1);

$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$siteName = (string)(function_exists('config') ? config('app.name', 'Manux') : 'Manux');
$logoSrc = (string)(function_exists('config') ? config('app.logo', '') : '');
$homeUrl = '/';
$categoriesUrl = '/categories';
$searchUrl = '/search';
if (class_exists(\App\Core\Routing\RouteCatalog::class)) {
    $catalog = \App\Core\Routing\RouteCatalog::getDefaultInstance();
    if ($catalog->has('forum.index')) $homeUrl = route('forum.index');
    if ($catalog->has('categories.index')) $categoriesUrl = route('categories.index');
    if ($catalog->has('search.index')) $searchUrl = route('search.index');
}

$resolvedTitle = (string)($pageTitle ?? __('messages.not_found_404'));
$resolvedSubtitle = (string)($pageContent ?? ($message ?? __('errors.not_found_404_subtitle')));

$themeResolution = function_exists('app') && app()->has(\App\Services\ThemeResolutionService::class)
    ? app(\App\Services\ThemeResolutionService::class)
    : new \App\Services\ThemeResolutionService();
$userId = (int)($_SESSION['user_id'] ?? $_SESSION['user']['id'] ?? 0);
$tenantId = 'default';
$theme = $themeResolution->resolveTheme($tenantId, $userId > 0 ? $userId : null);
$mode = $themeResolution->resolveMode($tenantId, $userId > 0 ? $userId : null);
$accent = $themeResolution->resolveAccent($tenantId, $userId > 0 ? $userId : null);

$pDir = \App\Core\Path::public('assets/maintenance/posters');
$pFiles = is_dir($pDir) ? glob($pDir . '/*.webp') : false;
$posters = [];
if ($pFiles !== false && !empty($pFiles)) {
    $posters = array_map(fn($f) => '/assets/maintenance/posters/' . basename($f), $pFiles);
    sort($posters, SORT_NATURAL);
}

$pCount = count($posters);
if ($pCount === 0) {
    $t1 = $t2 = $t3 = $t4 = [];
} elseif ($pCount === 1) {
    $t1 = $t2 = $t3 = $t4 = $posters;
} else {
    $chunks = array_chunk($posters, max(1, (int)ceil($pCount / 4)));
    $t1 = $chunks[0] ?? $posters;
    $t2 = $chunks[1] ?? $chunks[0] ?? $posters;
    $t3 = $chunks[2] ?? $chunks[0] ?? $posters;
    $t4 = $chunks[3] ?? $chunks[1] ?? $chunks[0] ?? $posters;
}

$buildTrack = static function (array $items): array {
    if (empty($items)) return [];
    $group = $items;
    while (count($group) < 8) $group = array_merge($group, $items);
    return array_merge($group, $group, $group);
};

$tracks = [
    ['class' => 'scroll-left-1', 'items' => $buildTrack($t1)],
    ['class' => 'scroll-right-1', 'items' => $buildTrack($t2)],
    ['class' => 'scroll-left-2', 'items' => $buildTrack($t3)],
    ['class' => 'scroll-right-2', 'items' => $buildTrack($t4)],
];

$modeOptions = [
    'dark' => ['icon' => 'fa-moon', 'lbl' => __('maintenance.modes.dark')],
    'light' => ['icon' => 'fa-sun', 'lbl' => __('maintenance.modes.light')],
    'midnight' => ['icon' => 'fa-star', 'lbl' => __('maintenance.modes.midnight')],
    'ocean' => ['icon' => 'fa-water', 'lbl' => __('maintenance.modes.ocean')],
];
$accentOptions = [
    'crimson' => __('maintenance.accents.crimson'),
    'emerald' => __('maintenance.accents.emerald'),
    'indigo' => __('maintenance.accents.indigo'),
    'amber' => __('maintenance.accents.amber'),
    'cyan' => __('maintenance.accents.cyan'),
];
$bgModeOptions = [
    'auto' => __('maintenance.bg_modes.auto'),
    'scrolling' => __('maintenance.bg_modes.scrolling'),
    'static' => __('maintenance.bg_modes.static'),
    'solid' => __('maintenance.bg_modes.solid'),
];
$dataSaverAttached = class_exists(\App\Plugins\DataSaverPlugin\DataSaverPlugin::class)
    && \App\Plugins\DataSaverPlugin\DataSaverPlugin::isAttached();
$dataSaverLevels = [
    'off' => __('maintenance.data_saver_levels.off'),
    'low' => __('maintenance.data_saver_levels.low'),
    'medium' => __('maintenance.data_saver_levels.medium'),
    'high' => __('maintenance.data_saver_levels.high'),
    'auto' => __('maintenance.data_saver_levels.auto'),
];
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" data-theme="<?= sanitize($mode) ?>" data-theme-accent="<?= sanitize($accent) ?>" class="mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?> accent-<?= sanitize($accent) ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= sanitize($resolvedTitle) ?> — <?= sanitize($siteName) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/themes/default/assets/css/pages/maintenance.css">
    <link rel="stylesheet" href="/themes/default/assets/css/pages/errors.css">
</head>
<body class="maintenance-body error-404-body mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?>">
    <div class="anime-bg-wall" id="anime-bg-wall" aria-hidden="true">
        <?php foreach ($tracks as $t): ?>
            <div class="anime-row"><div class="anime-row-track <?= $t['class'] ?>">
                <?php foreach ($t['items'] as $p): ?>
                    <img src="<?= sanitize((string)$p) ?>" alt="" class="anime-poster-img" width="180" height="260" loading="eager" decoding="async" data-no-data-saver="true">
                <?php endforeach; ?>
            </div></div>
        <?php endforeach; ?>
    </div>
    <div class="anime-bg-overlay" aria-hidden="true"></div><div class="ambient-glow" aria-hidden="true"></div>
    <canvas id="sakura-canvas" aria-hidden="true"></canvas>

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
                <button type="button" id="btn-open-customizer" class="sakura-toggle-btn" title="<?= sanitize(__('maintenance.appearance')) ?>" aria-label="<?= sanitize(__('maintenance.appearance')) ?>">
                    <i class="fa-solid fa-palette" aria-hidden="true"></i><span><?= sanitize(__('maintenance.appearance')) ?></span>
                </button>
            </div>
        </header>

        <main id="main-content" role="main">
            <section class="hero-section">
                <div class="hero-logo-box">
                    <?php if (!empty($logoSrc)): ?>
                        <img src="<?= sanitize($logoSrc) ?>" alt="<?= sanitize($siteName) ?>" class="hero-brand-logo-img" width="54" height="54" loading="eager" decoding="async">
                    <?php else: ?>
                        <div class="hero-brand-badge">
                            <div class="hero-flame-icon-wrap" aria-hidden="true"><i class="fa-solid fa-fire-flame-curved hero-flame-icon"></i></div>
                            <span class="hero-brand-name"><?= sanitize(strtoupper($siteName)) ?><span class="hero-brand-dot">.</span></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div><div class="notfound-glitch-badge"><span class="status-dot"></span><span><?= sanitize(__('messages.not_found_404')) ?></span></div></div>
                <h1 class="hero-title"><?= sanitize($resolvedTitle) ?></h1>
                <p class="hero-subtitle"><?= nl2br(sanitize($resolvedSubtitle)) ?></p>
            </section>

            <section class="letter-card glow-card">
                <div class="border-beam" aria-hidden="true"></div><div class="border-beam-glow" aria-hidden="true"></div>
                <div class="letter-card-header">
                    <div class="letter-badge"><span><?= sanitize(__('errors.page_not_found')) ?></span></div>
                    <div class="letter-date-chip"><i class="fa-regular fa-clock mr-1" aria-hidden="true"></i><span id="notfound-server-clock"><?= date('H:i:s') . ' UTC' ?></span></div>
                </div>

                <div class="notfound-search-section">
                    <form action="<?= sanitize($searchUrl) ?>" method="GET" class="notfound-search-form" role="search">
                        <i class="fa-solid fa-magnifying-glass notfound-search-icon" aria-hidden="true"></i>
                        <input type="text" name="q" class="notfound-search-input" placeholder="<?= sanitize(__('errors.quick_search_placeholder')) ?>" aria-label="<?= sanitize(__('errors.quick_search_title')) ?>" required>
                        <button type="submit" class="notfound-search-btn"><span><?= sanitize(__('errors.quick_search_btn')) ?></span><i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
                    </form>
                </div>

                <div class="notfound-nav-grid">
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
                    <button type="button" id="btn-go-back" class="notfound-nav-card">
                        <div class="notfound-nav-icon-wrap notfound-nav-icon-tertiary" aria-hidden="true"><i class="fa-solid fa-arrow-rotate-left"></i></div>
                        <h3 class="notfound-nav-title"><?= sanitize(__('errors.nav_back_title')) ?></h3>
                        <p class="notfound-nav-desc"><?= sanitize(__('errors.nav_back_desc')) ?></p>
                    </button>
                </div>
            </section>
        </main>

        <footer class="site-footer"><p class="footer-copy">© <?= date('Y') ?> <?= sanitize($siteName) ?>. <?= sanitize(__('messages.not_found_404')) ?></p></footer>
    </div>

    <div id="appearance-drawer" class="appearance-drawer-backdrop hidden" aria-hidden="true">
        <div class="appearance-drawer-modal">
            <div class="appearance-drawer-header">
                <h3 class="appearance-drawer-title"><?= sanitize(__('maintenance.customizer_title')) ?></h3>
                <button type="button" id="btn-close-customizer" class="appearance-drawer-close" aria-label="<?= sanitize(__('maintenance.close')) ?>">✕</button>
            </div>
            <div class="appearance-section">
                <label class="appearance-section-label"><?= sanitize(__('maintenance.theme_mode')) ?></label>
                <div class="mode-buttons-grid">
                    <?php foreach ($modeOptions as $mKey => $mOpt): ?>
                        <button type="button" data-mode-select="<?= $mKey ?>" class="btn-m-action btn-m-secondary"><i class="fa-solid <?= $mOpt['icon'] ?> mr-1"></i> <?= sanitize($mOpt['lbl']) ?></button>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="appearance-section">
                <label class="appearance-section-label"><?= sanitize(__('maintenance.accent_color')) ?></label>
                <div class="accent-buttons-row">
                    <?php foreach ($accentOptions as $aKey => $aLabel): ?>
                        <button type="button" data-accent-select="<?= $aKey ?>" title="<?= sanitize($aLabel) ?>" aria-label="<?= sanitize($aLabel) ?>" class="accent-btn accent-btn-<?= $aKey ?> <?= $accent === $aKey ? 'active' : '' ?>"><i class="fa-solid fa-check accent-check-icon" aria-hidden="true"></i></button>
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

    <script src="/themes/default/assets/js/pages/404.js"></script>
</body>
</html>
