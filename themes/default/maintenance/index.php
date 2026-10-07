<?php

declare(strict_types=1);

$config = $config ?? [];
$theme = (string)($theme ?? 'default');
$mode = (string)($mode ?? 'dark');
$accent = (string)($accent ?? 'crimson');
$preview = !empty($preview);
$canBypass = !empty($can_bypass);
$siteName = (string)(function_exists('config') ? config('app.name', 'Manux') : 'Manux');
$title = (string)($config['title'] ?? __('maintenance.default_heading'));
$message = (string)($config['message'] ?? __('maintenance.default_message'));
$contactEmail = (string)(function_exists('config') ? config('app.contact_email', '') : '');
$logoSrc = (string)(function_exists('config') ? config('app.logo', '') : '');

$totalThreads = $totalPosts = $totalUsers = 0;
if (function_exists('app') && app()->has(\App\Application\Services\CachedForumStatsService::class)) {
    try {
        $stats = app(\App\Application\Services\CachedForumStatsService::class)->getForumStats();
        $totalThreads = (int)($stats['total_threads'] ?? 0);
        $totalPosts = (int)($stats['total_posts'] ?? 0);
        $totalUsers = (int)($stats['total_users'] ?? 0);
    } catch (\Throwable) {
    }
}

$posters = (array)($config['posters'] ?? []);
if (empty($posters)) {
    $pDir = \App\Core\Path::public('assets/maintenance/posters');
    $pFiles = is_dir($pDir) ? glob($pDir . '/*.webp') : false;
    if ($pFiles !== false && !empty($pFiles)) {
        $posters = array_map(fn ($f) => '/assets/maintenance/posters/' . basename($f), $pFiles);
        sort($posters, SORT_NATURAL);
    }
}
$overlayOpacity = (float)($config['overlay_opacity'] ?? 0.82);
$animSpeed = (string)($config['animation_speed'] ?? 'normal');
$sakuraEnabled = !isset($config['sakura_enabled']) || !empty($config['sakura_enabled']);
$estimatedEndAt = !empty($config['estimated_end_at']) ? (string)$config['estimated_end_at'] : null;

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
    if (empty($items)) {
        return [];
    }
    $group = $items;
    while (count($group) < 8) {
        $group = array_merge($group, $items);
    }
    return array_merge($group, $group, $group);
};
$tracks = [
    ['class' => 'scroll-left-1', 'items' => $buildTrack($t1)],
    ['class' => 'scroll-right-1', 'items' => $buildTrack($t2)],
    ['class' => 'scroll-left-2', 'items' => $buildTrack($t3)],
    ['class' => 'scroll-right-2', 'items' => $buildTrack($t4)],
];
$csrfToken = class_exists(\App\Http\Middlewares\CsrfMiddleware::class) ? \App\Http\Middlewares\CsrfMiddleware::getToken() : '';
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$countdownLabels = [
    'days' => ['id' => 'val-days', 'lbl' => __('maintenance.countdown.days')], 'hours' => ['id' => 'val-hours', 'lbl' => __('maintenance.countdown.hours')],
    'minutes' => ['id' => 'val-mins', 'lbl' => __('maintenance.countdown.minutes')], 'seconds' => ['id' => 'val-secs', 'lbl' => __('maintenance.countdown.seconds')],
];
$modeOptions = [
    'dark' => ['icon' => 'fa-moon', 'lbl' => __('maintenance.modes.dark')], 'light' => ['icon' => 'fa-sun', 'lbl' => __('maintenance.modes.light')],
    'midnight' => ['icon' => 'fa-star', 'lbl' => __('maintenance.modes.midnight')], 'ocean' => ['icon' => 'fa-water', 'lbl' => __('maintenance.modes.ocean')],
];
$accentOptions = [
    'crimson' => __('maintenance.accents.crimson'), 'emerald' => __('maintenance.accents.emerald'),
    'indigo' => __('maintenance.accents.indigo'), 'amber' => __('maintenance.accents.amber'), 'cyan' => __('maintenance.accents.cyan'),
];
$bgModeOptions = [
    'auto' => __('maintenance.bg_modes.auto'), 'scrolling' => __('maintenance.bg_modes.scrolling'),
    'static' => __('maintenance.bg_modes.static'), 'solid' => __('maintenance.bg_modes.solid'),
];
$dataSaverAttached = class_exists(\App\Plugins\DataSaverPlugin\DataSaverPlugin::class) && \App\Plugins\DataSaverPlugin\DataSaverPlugin::isAttached();
$dataSaverLevels = [
    'off' => __('maintenance.data_saver_levels.off'), 'low' => __('maintenance.data_saver_levels.low'),
    'medium' => __('maintenance.data_saver_levels.medium'), 'high' => __('maintenance.data_saver_levels.high'),
    'auto' => __('maintenance.data_saver_levels.auto'),
];
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" data-theme="<?= sanitize($mode) ?>" data-theme-accent="<?= sanitize($accent) ?>" data-preview="<?= $preview ? 'true' : 'false' ?>" data-anim-speed="<?= sanitize($animSpeed) ?>" data-overlay-opacity="<?= $overlayOpacity ?>" class="mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?> accent-<?= sanitize($accent) ?>">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <meta name="csrf-token" content="<?= sanitize($csrfToken, 'attr') ?>">
    <title><?= sanitize($title) ?> — <?= sanitize($siteName) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link rel="stylesheet" href="/themes/default/assets/css/pages/maintenance.css">
</head>
<body class="maintenance-body mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?>">
    <div class="anime-bg-wall" id="anime-bg-wall" aria-hidden="true">
        <?php foreach ($tracks as $t): ?>
            <div class="anime-row"><div class="anime-row-track <?= $animSpeed !== 'off' ? $t['class'] : '' ?>">
                <?php foreach ($t['items'] as $p): ?>
                    <img src="<?= sanitize((string)$p) ?>" alt="" class="anime-poster-img" width="180" height="260" loading="eager" decoding="async" data-no-data-saver="true">
                <?php endforeach; ?>
            </div></div>
        <?php endforeach; ?>
    </div>
    <div class="anime-bg-overlay" aria-hidden="true"></div><div class="ambient-glow" aria-hidden="true"></div>
    <?php if ($sakuraEnabled): ?><canvas id="sakura-canvas" aria-hidden="true"></canvas><?php endif; ?>
    <div class="site-wrapper">
        <header class="site-header">
            <div class="header-actions">
                <div class="lang-switcher" role="group" aria-label="<?= sanitize(__('theme.footer.language')) ?>">
                    <?php foreach (['tr' => 'TR', 'en' => 'EN', 'de' => 'DE'] as $lCode => $lLabel): ?>
                        <a href="?lang=<?= $lCode ?>" class="lang-btn <?= $currentLocale === $lCode ? 'active' : '' ?>"><?= $lLabel ?></a>
                    <?php endforeach; ?>
                </div>
                <?php if ($sakuraEnabled): ?>
                    <button type="button" id="btn-sakura-toggle" class="sakura-toggle-btn active" title="<?= sanitize(__('maintenance.toggle_effects')) ?>" aria-label="<?= sanitize(__('maintenance.toggle_effects')) ?>" aria-pressed="true">
                        <span class="sakura-icon-wrap" aria-hidden="true">🌸</span><span class="sakura-label-text"><?= sanitize(__('maintenance.toggle_effects')) ?></span><span class="sakura-status-dot" aria-hidden="true"></span>
                    </button>
                <?php endif; ?>
                <button type="button" id="btn-open-customizer" class="sakura-toggle-btn" title="<?= sanitize(__('maintenance.appearance')) ?>" aria-label="<?= sanitize(__('maintenance.appearance')) ?>">
                    <i class="fa-solid fa-palette" aria-hidden="true"></i><span><?= sanitize(__('maintenance.appearance')) ?></span>
                </button>
            </div>
        </header>
        <main id="main-content" role="main">
            <?php if ($preview): ?><div class="preview-pill-banner"><i class="fa-solid fa-eye mr-1"></i><?= sanitize(__('maintenance.preview_banner')) ?></div><?php endif; ?>
            <section class="hero-section">
                <div class="hero-logo-box">
                    <?php if (!empty($logoSrc)): ?>
                        <img src="<?= sanitize($logoSrc) ?>" alt="<?= sanitize($siteName) ?>" class="hero-brand-logo-img" width="54" height="54" loading="eager" decoding="async">
                    <?php else: ?>
                        <div class="hero-brand-badge">
                            <div class="hero-flame-icon-wrap" aria-hidden="true"><i class="fa-solid fa-fire-flame-curved hero-flame-icon"></i></div>
                            <span class="hero-brand-name"><?= sanitize($siteName) ?><span class="hero-brand-dot">.</span></span>
                        </div>
                    <?php endif; ?>
                </div>
                <div><div class="period-badge"><span class="status-dot"></span><span><?= sanitize(__('maintenance.badge_active')) ?></span></div></div>
                <h1 class="hero-title"><?= sanitize($title) ?></h1>
                <p class="hero-subtitle"><?= nl2br(sanitize($message)) ?></p>
            </section>
            <section class="letter-card glow-card">
                <div class="border-beam" aria-hidden="true"></div><div class="border-beam-glow" aria-hidden="true"></div>
                <div class="letter-card-header">
                    <div class="letter-badge"><span><?= sanitize(__('maintenance.title')) ?></span></div>
                    <div class="letter-date-chip"><i class="fa-regular fa-clock mr-1" aria-hidden="true"></i><span id="maintenance-server-clock"><?= date('H:i:s') . ' UTC' ?></span></div>
                </div>
                <div class="maintenance-info-grid">
                    <div class="maintenance-info-card">
                        <div class="m-info-icon-wrap m-info-icon-primary" aria-hidden="true"><i class="fa-solid fa-database"></i></div>
                        <div class="m-info-body"><h3 class="m-info-title"><?= sanitize(__('maintenance.info_database_title')) ?></h3><p class="m-info-desc"><?= sanitize(__('maintenance.info_database_desc')) ?></p></div>
                    </div>
                    <div class="maintenance-info-card">
                        <div class="m-info-icon-wrap m-info-icon-success" aria-hidden="true"><i class="fa-solid fa-shield-halved"></i></div>
                        <div class="m-info-body"><h3 class="m-info-title"><?= sanitize(__('maintenance.info_security_title')) ?></h3><p class="m-info-desc"><?= sanitize(__('maintenance.info_security_desc')) ?></p></div>
                    </div>
                </div>
                <?php if ($estimatedEndAt !== null): ?>
                    <div class="countdown-section" id="maintenance-countdown" data-target-time="<?= sanitize($estimatedEndAt) ?>">
                        <div class="countdown-grid">
                            <?php foreach ($countdownLabels as $cd): ?>
                                <div class="countdown-box"><span class="countdown-val" id="<?= $cd['id'] ?>">00</span><span class="countdown-lbl"><?= sanitize($cd['lbl']) ?></span></div>
                            <?php endforeach; ?>
                        </div>
                        <div id="ongoing-msg" class="countdown-ongoing-text hidden"><i class="fa-solid fa-clock-rotate-left mr-1"></i><?= sanitize(__('maintenance.ongoing_status')) ?></div>
                    </div>
                <?php else: ?>
                    <div class="system-pulse-box"><span class="system-pulse-dot" aria-hidden="true"></span><span class="system-pulse-text"><?= sanitize(__('maintenance.ongoing_status')) ?></span></div>
                <?php endif; ?>
                <?php if ($totalThreads > 0 || $totalPosts > 0 || $totalUsers > 0): ?>
                    <div class="maintenance-stats-grid">
                        <div class="m-stat-item"><span class="m-stat-val"><?= number_format($totalThreads) ?></span><span class="m-stat-lbl"><?= sanitize(__('maintenance.stats_threads')) ?></span></div>
                        <div class="m-stat-item"><span class="m-stat-val"><?= number_format($totalPosts) ?></span><span class="m-stat-lbl"><?= sanitize(__('maintenance.stats_posts')) ?></span></div>
                        <div class="m-stat-item"><span class="m-stat-val"><?= number_format($totalUsers) ?></span><span class="m-stat-lbl"><?= sanitize(__('maintenance.stats_users')) ?></span></div>
                    </div>
                <?php endif; ?>
                <div class="maintenance-actions-bar">
                    <button type="button" id="btn-recheck-status" class="btn-m-action btn-m-primary"><i class="fa-solid fa-arrows-rotate"></i><span><?= sanitize(__('maintenance.recheck')) ?></span></button>
                    <?php if (!empty($contactEmail)): ?>
                        <a href="mailto:<?= sanitize($contactEmail) ?>" class="btn-m-action btn-m-secondary"><i class="fa-regular fa-envelope"></i><span><?= sanitize(__('maintenance.support_contact')) ?></span></a>
                    <?php endif; ?>
                </div>
            </section>
        </main>
        <footer class="site-footer"><p class="footer-copy">© <?= date('Y') ?> <?= sanitize($siteName) ?>. <?= sanitize(__('maintenance.title')) ?></p></footer>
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
    <?php if ($canBypass): ?>
        <aside id="bypass-prompt-card" class="bypass-floating-card" aria-label="<?= sanitize(__('maintenance.bypass.badge')) ?>">
            <div class="bypass-card-inner">
                <div class="bypass-card-header">
                    <div class="bypass-badge"><i class="fa-solid fa-shield-halved mr-1"></i><span><?= sanitize(__('maintenance.bypass.badge')) ?></span></div>
                    <button type="button" id="btn-dismiss-bypass" class="bypass-btn-close" aria-label="<?= sanitize(__('maintenance.close')) ?>">✕</button>
                </div>
                <h2 class="bypass-title"><?= sanitize(__('maintenance.bypass.title')) ?></h2>
                <p class="bypass-desc"><?= sanitize(__('maintenance.bypass.question')) ?></p>
                <div class="bypass-checkbox-wrap">
                    <label class="bypass-custom-checkbox-label" for="bypass-remember-check">
                        <input type="checkbox" id="bypass-remember-check" class="bypass-real-checkbox">
                        <span class="bypass-custom-box" aria-hidden="true"><svg class="bypass-check-icon" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg></span>
                        <span class="bypass-remember-text"><?= sanitize(__('maintenance.bypass.remember_choice')) ?></span>
                    </label>
                </div>
                <div class="bypass-actions-row">
                    <button type="button" id="btn-proceed-site" class="btn-bypass-primary"><span><?= sanitize(__('maintenance.bypass.proceed_site')) ?></span><i class="fa-solid fa-arrow-right bypass-arrow-icon"></i></button>
                    <button type="button" id="btn-stay-maintenance" class="btn-bypass-secondary"><span><?= sanitize(__('maintenance.bypass.stay_on_page')) ?></span></button>
                </div>
            </div>
        </aside>
    <?php endif; ?>
    <script src="/themes/default/assets/js/pages/maintenance.js"></script>
</body>
</html>
