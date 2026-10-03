<?php

declare(strict_types=1);

$context = \App\View\Presenters\ErrorPagePresenter::buildContext(get_defined_vars());
extract($context, EXTR_SKIP);

$statusCode = (int)($statusCode ?? 500);
$title = (string)($title ?? ($pageTitle ?? __('messages.server_error')));
$message = (string)($message ?? ($pageContent ?? __('errors.internal_error')));
$timestamp = (string)($timestamp ?? date('Y-m-d H:i:s T'));
$requestUri = (string)($requestUri ?? ($_SERVER['REQUEST_URI'] ?? '/'));
$correlationId = (string)($correlationId ?? ('ERR-' . strtoupper(substr(hash('sha256', hrtime(true) . (string)microtime()), 0, 12))));
$debugDetails = $debugDetails ?? null;

$rawErrorPayload = implode(PHP_EOL, [
    __('admin.error_page.status_code') . ': ' . $statusCode,
    __('admin.error_page.title_label') . ': ' . $title,
    __('admin.error_page.message_label') . ': ' . $message,
    __('admin.error_page.timestamp') . ': ' . $timestamp,
    __('admin.error_page.request_uri') . ': ' . $requestUri,
    __('admin.common.correlation_id') . ': ' . $correlationId,
]);
$rawTracePayload = $debugDetails !== null
    ? __('admin.error_page.file') . ': ' . $debugDetails['file'] . ':' . $debugDetails['line']
        . PHP_EOL . PHP_EOL . __('admin.error_page.technical_details') . ':' . PHP_EOL . $debugDetails['raw']
    : '';
?>
<!DOCTYPE html>
<html lang="<?= sanitize($currentLocale) ?>" data-theme="<?= sanitize($mode) ?>" data-theme-accent="<?= sanitize($accent) ?>" data-preview="false" data-anim-speed="<?= sanitize($animSpeed) ?>" data-overlay-opacity="<?= $overlayOpacity ?>" class="mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?> accent-<?= sanitize($accent) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow, noarchive">
    <title><?= sanitize($title . ' — ' . $siteName) ?></title>
    <?php \App\View\Theme\StyleLoader::getInstance()->clear()->load(['outfit', 'fontawesome', 'error_page_css', 'admin_theme_bootstrap_js', 'error_page_js']); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="maintenance-body error-500-body mode-<?= sanitize($mode) ?> <?= $mode === 'light' ? 'light' : 'dark' ?>">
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
            <div id="raw-error-payload" class="hidden"><?= sanitize($rawErrorPayload) ?></div>
            <?php if ($debugDetails !== null): ?>
                <div id="raw-trace-payload" class="hidden"><?= sanitize($rawTracePayload) ?></div>
            <?php endif; ?>

            <section class="error-card-container glow-card">
                <div class="border-beam" aria-hidden="true"></div>
                <div class="border-beam-glow" aria-hidden="true"></div>
                <span class="error-hero-watermark" aria-hidden="true"><?= $statusCode ?></span>
                <header class="error-card-header error-entrance error-entrance-delay-1">
                    <div class="error-card-brand">
                        <div class="error-card-brand-icon error-icon-pulse">
                            <i class="fa-solid fa-triangle-exclamation"></i>
                        </div>
                        <div class="error-card-brand-text">
                            <strong><?= sanitize($siteName) ?></strong>
                            <span><?= sanitize(__('admin.error_page.handler_tag')) ?></span>
                        </div>
                    </div>
                    <span class="error-status-badge error-status-badge--danger">
                        <span class="w-2 h-2 rounded-full bg-danger animate-pulse"></span>
                        <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                        <span><?= sanitize(__('admin.error_page.status_server', ['status' => $statusCode])) ?></span>
                    </span>
                </header>

                <div class="error-summary-section error-entrance error-entrance-delay-2">
                    <div class="error-title-row">
                        <h1 class="error-title">
                            <i class="fa-solid fa-bug text-danger"></i>
                            <span><?= sanitize($title) ?></span>
                        </h1>
                        <span class="error-code-tag" title="<?= sanitize(__('admin.common.correlation_id')) ?>">
                            <i class="fa-solid fa-fingerprint text-[10px] text-primary mr-1"></i><?= sanitize($correlationId) ?>
                        </span>
                    </div>

                    <div class="error-summary-box">
                        <div class="error-summary-box__content">
                            <div class="font-bold text-white mb-1 flex items-center gap-1.5">
                                <i class="fa-solid fa-circle-info text-danger"></i> <?= sanitize(__('admin.error_page.error_summary')) ?>:
                            </div>
                            <div><?= sanitize($message) ?></div>
                        </div>
                        <button type="button" id="btn-copy-error" data-original-text="<?= sanitize(__('admin.error_page.copy')) ?>" data-copied-text="<?= sanitize(__('admin.error_page.copied')) ?>" class="btn btn--secondary btn--sm error-copy-btn">
                            <i id="copy-icon" class="fa-solid fa-copy text-[11px]"></i>
                            <span id="copy-text"><?= sanitize(__('admin.error_page.copy')) ?></span>
                        </button>
                    </div>
                </div>

                <?php if ($debugDetails !== null): ?>
                    <div class="error-trace-box error-entrance error-entrance-delay-3">
                        <div class="error-trace-box__header">
                            <button type="button" id="btn-toggle-trace" class="error-trace-box__toggle">
                                <i id="trace-chevron" class="fa-solid fa-chevron-down text-[10px] text-primary"></i>
                                <span><?= sanitize(__('admin.error_page.technical_details')) ?></span>
                            </button>
                            <button type="button" id="btn-copy-trace" data-original-text="<?= sanitize(__('admin.error_page.copy')) ?>" data-copied-text="<?= sanitize(__('admin.error_page.copied')) ?>" class="btn btn--secondary btn--sm error-copy-btn">
                                <i id="copy-trace-icon" class="fa-solid fa-copy text-[10px]"></i>
                                <span id="copy-trace-text"><?= sanitize(__('admin.error_page.copy')) ?></span>
                            </button>
                        </div>
                        <div id="trace-container" class="hidden error-trace-box__container">
                            <div class="error-trace-box__file">
                                <i class="fa-solid fa-file-code text-xs text-primary"></i>
                                <span class="truncate"><?= sanitize($debugDetails['file']) ?>:<?= $debugDetails['line'] ?></span>
                            </div>
                            <pre class="error-trace-box__pre"><?= sanitize($debugDetails['trace']) ?></pre>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="error-info-grid error-entrance error-entrance-delay-4">
                    <div class="error-info-card" data-copyable-card data-copy-value="<?= sanitize($timestamp) ?>" title="<?= sanitize(__('admin.common.click_to_copy')) ?>">
                        <div class="error-info-card__icon">
                            <i class="card-icon fa-solid fa-clock"></i>
                            <i class="card-copy-icon fa-solid fa-copy"></i>
                        </div>
                        <div class="error-info-card__content">
                            <span class="error-info-card__label"><?= sanitize(__('admin.error_page.timestamp')) ?></span>
                            <div class="error-info-card__value"><?= sanitize($timestamp) ?></div>
                        </div>
                    </div>

                    <div class="error-info-card" data-copyable-card data-copy-value="<?= $statusCode ?> <?= sanitize(__('admin.common.server_status')) ?>" title="<?= sanitize(__('admin.common.click_to_copy')) ?>">
                        <div class="error-info-card__icon error-info-card__icon--warning">
                            <i class="card-icon fa-solid fa-shield-cat"></i>
                            <i class="card-copy-icon fa-solid fa-copy"></i>
                        </div>
                        <div class="error-info-card__content">
                            <span class="error-info-card__label"><?= sanitize(__('admin.error_page.status_code')) ?></span>
                            <div class="error-info-card__value text-danger"><?= $statusCode ?> <?= sanitize(__('admin.common.server_status')) ?></div>
                        </div>
                    </div>

                    <div class="error-info-card" data-copyable-card data-copy-value="<?= sanitize($requestUri) ?>" title="<?= sanitize(__('admin.common.click_to_copy')) ?>">
                        <div class="error-info-card__icon error-info-card__icon--success">
                            <i class="card-icon fa-solid fa-link"></i>
                            <i class="card-copy-icon fa-solid fa-copy"></i>
                        </div>
                        <div class="error-info-card__content">
                            <span class="error-info-card__label"><?= sanitize(__('admin.error_page.request_uri')) ?></span>
                            <div class="error-info-card__value text-success"><?= sanitize($requestUri) ?></div>
                        </div>
                    </div>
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
