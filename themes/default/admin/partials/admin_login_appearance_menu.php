<?php

declare(strict_types=1);

$presentation = $loginPresentation ?? get_defined_vars();
$currentLocale = (string)($_GET['lang'] ?? ($_SESSION['locale'] ?? 'tr'));
$sakuraActive = !isset($presentation['sakura_enabled']) || !empty($presentation['sakura_enabled']);
$modeOptions = [
    'dark' => ['icon' => 'fa-moon', 'lbl' => __('admin.login_appearance.mode_dark')],
    'light' => ['icon' => 'fa-sun', 'lbl' => __('admin.login_appearance.mode_light')],
    'midnight' => ['icon' => 'fa-star', 'lbl' => __('admin.login_appearance.mode_midnight')],
    'ocean' => ['icon' => 'fa-water', 'lbl' => __('admin.login_appearance.mode_ocean')],
];
$accentOptions = [
    'crimson' => __('admin.login_appearance.accent_crimson'),
    'emerald' => __('admin.login_appearance.accent_emerald'),
    'indigo' => __('admin.login_appearance.accent_indigo'),
    'amber' => __('admin.login_appearance.accent_amber'),
    'cyan' => __('admin.login_appearance.accent_cyan'),
];
$bgModeOptions = [
    'auto' => __('admin.login_appearance.bg_auto'),
    'moving_posters' => __('admin.login_appearance.bg_moving_posters'),
    'static_posters' => __('admin.login_appearance.bg_static_posters'),
    'solid' => __('admin.login_appearance.bg_solid'),
];
$dsLevels = [
    'off' => __('admin.login_appearance.data_saver_off'),
    'low' => __('admin.login_appearance.data_saver_low'),
    'medium' => __('admin.login_appearance.data_saver_medium'),
    'high' => __('admin.login_appearance.data_saver_high'),
];
?>

<header class="admin-login-header">
    <div class="header-actions">
        <div class="lang-switcher" role="group" aria-label="<?= sanitize(__('theme.footer.language')) ?>">
            <?php foreach (['tr' => 'TR', 'en' => 'EN', 'de' => 'DE'] as $lCode => $lLabel): ?>
                <a href="?lang=<?= $lCode ?>" class="lang-btn <?= $currentLocale === $lCode ? 'active' : '' ?>" data-lang-code="<?= $lCode ?>"><?= $lLabel ?></a>
            <?php endforeach; ?>
        </div>
        <?php if ($sakuraActive): ?>
            <button type="button" id="btn-sakura-toggle" class="sakura-toggle-btn active" title="<?= sanitize(__('admin.login_appearance.toggle_sakura')) ?>" aria-label="<?= sanitize(__('admin.login_appearance.toggle_sakura')) ?>" aria-pressed="true">
                <span class="sakura-icon-wrap" aria-hidden="true">🌸</span>
                <span class="sakura-label-text btn-text"><?= sanitize(__('admin.login_appearance.toggle_sakura')) ?></span>
                <span class="sakura-status-dot" aria-hidden="true"></span>
            </button>
        <?php endif; ?>
        <button type="button" id="admin-login-appearance-toggle" class="sakura-toggle-btn admin-login-appearance-btn" title="<?= sanitize(__('admin.login_appearance.menu_button')) ?>" aria-label="<?= sanitize(__('admin.login_appearance.menu_button')) ?>" aria-expanded="false">
            <i class="fa-solid fa-palette" aria-hidden="true"></i>
            <span class="btn-text"><?= sanitize(__('admin.login_appearance.menu_button')) ?></span>
        </button>
    </div>
</header>

<div id="admin-login-appearance-drawer" class="appearance-drawer-backdrop is-hidden" role="dialog" aria-modal="true" aria-label="<?= sanitize(__('admin.login_appearance.menu_title')) ?>" aria-hidden="true">
    <div class="appearance-drawer-modal">
        <div class="appearance-drawer-header">
            <h3 class="appearance-drawer-title">
                <i class="fa-solid fa-sliders text-brand mr-1" aria-hidden="true"></i>
                <?= sanitize(__('admin.login_appearance.menu_title')) ?>
            </h3>
            <button type="button" id="admin-login-appearance-close" class="appearance-drawer-close" aria-label="<?= sanitize(__('admin.login_appearance.close')) ?>">✕</button>
        </div>

        <div class="appearance-section">
            <label class="appearance-section-label"><?= sanitize(__('admin.login_appearance.theme_mode')) ?></label>
            <div class="mode-buttons-grid">
                <?php foreach ($modeOptions as $mKey => $mOpt): ?>
                    <button type="button" data-set-mode="<?= $mKey ?>" data-mode-select="<?= $mKey ?>" class="btn-m-action btn-m-secondary">
                        <i class="fa-solid <?= $mOpt['icon'] ?> mr-1" aria-hidden="true"></i>
                        <span><?= sanitize($mOpt['lbl']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="appearance-section">
            <label class="appearance-section-label"><?= sanitize(__('admin.login_appearance.theme_accent')) ?></label>
            <div class="accent-buttons-row">
                <?php foreach ($accentOptions as $aKey => $aLabel): ?>
                    <button type="button" data-set-accent="<?= $aKey ?>" data-accent-select="<?= $aKey ?>" title="<?= sanitize($aLabel) ?>" aria-label="<?= sanitize($aLabel) ?>" class="accent-btn accent-btn-<?= $aKey ?>">
                        <i class="fa-solid fa-check accent-check-icon" aria-hidden="true"></i>
                    </button>
                <?php endforeach; ?>
            </div>
        </div>

        <div class="appearance-section">
            <div class="drawer-section-header">
                <label class="appearance-section-label" for="bg-mode-slider"><?= sanitize(__('admin.login_appearance.bg_type')) ?></label>
                <span class="drawer-mode-badge" id="bg-mode-badge"><?= sanitize(__('admin.login_appearance.bg_moving_posters')) ?></span>
            </div>
            <div class="perf-slider-wrapper">
                <div class="perf-slider-container">
                    <div class="perf-slider-track-wrap">
                        <div class="perf-slider-track-bg"></div>
                        <div class="perf-slider-track-fill" id="bg-mode-track-fill"></div>
                        <input type="range" min="0" max="3" step="1" value="1" id="bg-mode-slider" class="perf-slider" aria-label="<?= sanitize(__('admin.login_appearance.bg_type')) ?>">
                    </div>
                    <div class="perf-slider-ticks" role="tablist">
                        <?php $bIdx = 0; foreach ($bgModeOptions as $bKey => $bLabel): ?>
                            <button type="button" class="perf-slider-tick <?= $bIdx === 1 ? 'active' : '' ?>" data-set-bg="<?= $bKey ?>" data-bg-idx="<?= $bIdx ?>" data-bg-key="<?= $bKey ?>" title="<?= sanitize($bLabel) ?>">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label"><?= sanitize($bLabel) ?></span>
                            </button>
                        <?php $bIdx++; endforeach; ?>
                    </div>
                </div>
            </div>
        </div>

        <div class="appearance-section">
            <div class="drawer-section-header">
                <label class="appearance-section-label" for="datasaver-slider"><?= sanitize(__('admin.login_appearance.data_saver_title')) ?></label>
                <span class="drawer-mode-badge" id="datasaver-badge"><?= sanitize(__('admin.login_appearance.data_saver_off')) ?></span>
            </div>
            <div class="perf-slider-wrapper" id="datasaver-track-wrap">
                <div class="perf-slider-container">
                    <div class="perf-slider-track-wrap">
                        <div class="perf-slider-track-bg"></div>
                        <div class="perf-slider-track-fill" id="datasaver-track-fill"></div>
                        <input type="range" min="0" max="3" step="1" value="0" id="datasaver-slider" class="perf-slider" aria-label="<?= sanitize(__('admin.login_appearance.data_saver_title')) ?>">
                    </div>
                    <div class="perf-slider-ticks" role="tablist">
                        <?php $dIdx = 0; foreach ($dsLevels as $dKey => $dLabel): ?>
                            <button type="button" class="perf-slider-tick <?= $dIdx === 0 ? 'active' : '' ?>" data-ds-idx="<?= $dIdx ?>" data-ds-key="<?= $dKey ?>" title="<?= sanitize($dLabel) ?>">
                                <span class="perf-slider-tick__dot"></span>
                                <span class="perf-slider-tick__label"><?= sanitize($dLabel) ?></span>
                            </button>
                        <?php $dIdx++; endforeach; ?>
                    </div>
                </div>
            </div>
            <div class="data-saver-auto-footer">
                <label class="custom-checkbox-label" for="datasaver-auto-check">
                    <input type="checkbox" id="datasaver-auto-check" class="custom-checkbox-input">
                    <span class="custom-checkbox-box" aria-hidden="true">
                        <svg class="custom-check-icon" viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor" stroke-width="3.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                    </span>
                    <span class="custom-checkbox-text"><?= sanitize(__('admin.login_appearance.data_saver_auto')) ?></span>
                </label>
            </div>
        </div>

        <div class="appearance-drawer-footer">
            <button type="button" id="admin-login-appearance-reset" class="btn-m-action btn-m-secondary w-full">
                <i class="fa-solid fa-rotate-left mr-1" aria-hidden="true"></i>
                <span><?= sanitize(__('admin.login_appearance.reset_local')) ?></span>
            </button>
        </div>
    </div>
</div>
