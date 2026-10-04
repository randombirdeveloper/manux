<?php

declare(strict_types=1);

$themeDefaults = $themeDefaults ?? [
    'mode' => 'dark',
    'accent' => 'crimson',
    'density' => 'comfortable',
    'font_scale' => 'md',
    'optimization_default' => 'off',
    'version' => 1,
    'mode_colors' => $baseTokens ?? [],
];

$activeMode = (string)($themeDefaults['mode'] ?? 'dark');
$activeAccent = (string)($themeDefaults['accent'] ?? 'crimson');
$activeDensity = (string)($themeDefaults['density'] ?? 'comfortable');
$activeFontScale = (string)($themeDefaults['font_scale'] ?? 'md');
$activeOptimization = (string)($themeDefaults['optimization_default'] ?? 'off');
$expectedVersion = (int)($themeDefaults['version'] ?? 1);
$modeColors = (array)($themeDefaults['mode_colors'] ?? ($baseTokens ?? []));

$accentPresets = [
    'crimson' => ['name' => (string)__('admin.theme_editor.accent_crimson'), 'color' => '#D91438', 'class' => 'bg-rose-600'],
    'emerald' => ['name' => (string)__('admin.theme_editor.accent_emerald'), 'color' => '#059669', 'class' => 'bg-emerald-600'],
    'indigo'  => ['name' => (string)__('admin.theme_editor.accent_indigo'),  'color' => '#6366F1', 'class' => 'bg-indigo-600'],
    'amber'   => ['name' => (string)__('admin.theme_editor.accent_amber'),   'color' => '#D97706', 'class' => 'bg-amber-500'],
    'cyan'    => ['name' => (string)__('admin.theme_editor.accent_cyan'),    'color' => '#06B6D4', 'class' => 'bg-cyan-500'],
];

$isCustomAccent = !array_key_exists($activeAccent, $accentPresets);
$customAccentHex = $isCustomAccent ? $activeAccent : '#D91438';

$modes = [
    'midnight' => ['title' => (string)__('theme.customizer.mode_midnight'), 'desc' => (string)__('admin.theme_editor.desc_midnight')],
    'light'    => ['title' => (string)__('theme.customizer.mode_light'),    'desc' => (string)__('admin.theme_editor.desc_light')],
    'dark'     => ['title' => (string)__('theme.customizer.mode_dark'),     'desc' => (string)__('admin.theme_editor.desc_dark')],
    'ocean'    => ['title' => (string)__('theme.customizer.mode_ocean'),    'desc' => (string)__('admin.theme_editor.desc_ocean')],
];

$colorTokenLabels = [
    '--color-bg' => (string)__('admin.theme_editor.token_bg'),
    '--color-surface' => (string)__('admin.theme_editor.token_surface'),
    '--color-surface-elevated' => (string)__('admin.theme_editor.token_surface_elevated'),
    '--color-border' => (string)__('admin.theme_editor.token_border'),
    '--color-surface-hover' => (string)__('admin.theme_editor.token_surface_hover'),
    '--color-text' => (string)__('admin.theme_editor.token_text'),
    '--color-text-muted' => (string)__('admin.theme_editor.token_text_muted'),
];
?>

<div class="admin-page-container">
    <div class="admin-page-hero">
        <div class="admin-page-hero__main">
            <div class="admin-page-hero__icon">
                <i class="fa-solid fa-swatchbook"></i>
            </div>
            <div>
                <h1 class="admin-page-hero__title">
                    <span><?= sanitize($pageTitle) ?></span>
                </h1>
            </div>
        </div>
        <div class="admin-page-hero__actions">
            <a href="<?= route('admin.themes') ?>" class="admin-btn admin-btn--secondary">
                <i class="fa-solid fa-arrow-left"></i>
                <span><?= sanitize(__('admin.common.back')) ?></span>
            </a>
        </div>
    </div>

    <?php if (!empty($successMessage)): ?>
        <div class="p-4 rounded-xl bg-emerald-500/10 border border-emerald-500/20 text-emerald-400 text-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-check"></i>
            <span><?= sanitize($successMessage) ?></span>
        </div>
    <?php endif; ?>

    <?php if (!empty($errorMessage)): ?>
        <div class="p-4 rounded-xl bg-rose-500/10 border border-rose-500/20 text-rose-400 text-sm flex items-center gap-3">
            <i class="fa-solid fa-circle-exclamation"></i>
            <span><?= sanitize($errorMessage) ?></span>
        </div>
    <?php endif; ?>

    <form action="<?= route('admin.themes.update', ['id' => urlencode($themeId)]) ?>" method="POST" id="theme-defaults-form">
        <?= csrf_field() ?>
        <input type="hidden" name="expected_version" value="<?= $expectedVersion ?>">

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
            <div class="lg:col-span-7 space-y-6">
                <div class="admin-panel">
                    <div class="admin-panel__header">
                        <div class="admin-panel__icon">
                            <i class="fa-solid fa-circle-half-stroke"></i>
                        </div>
                        <h3 class="admin-panel__title"><?= sanitize(__('admin.theme_editor.default_appearance_mode')) ?></h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <?php foreach ($modes as $mKey => $mInfo): ?>
                            <label class="relative flex flex-col p-4 rounded-xl border border-dark-border bg-dark-bg/60 cursor-pointer hover:border-brand-600 transition-all select-none">
                                <div class="flex items-center justify-between mb-1">
                                    <span class="text-sm font-bold text-white"><?= sanitize($mInfo['title']) ?></span>
                                    <input type="radio" name="mode" value="<?= $mKey ?>" <?= $activeMode === $mKey ? 'checked' : '' ?> class="accent-brand-600">
                                </div>
                                <span class="text-xs text-dark-muted"><?= sanitize($mInfo['desc']) ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="admin-panel">
                    <div class="admin-panel__header">
                        <div class="admin-panel__icon">
                            <i class="fa-solid fa-droplet"></i>
                        </div>
                        <h3 class="admin-panel__title"><?= sanitize(__('admin.theme_editor.default_accent_color')) ?></h3>
                    </div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
                        <?php foreach ($accentPresets as $aKey => $aInfo): ?>
                            <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/60 cursor-pointer hover:border-brand-600 transition-all select-none">
                                <span class="w-4 h-4 rounded-full flex-shrink-0 <?= $aInfo['class'] ?>"></span>
                                <span class="text-xs font-semibold text-white flex-1"><?= sanitize($aInfo['name']) ?></span>
                                <input type="radio" name="accent" value="<?= $aKey ?>" <?= (!$isCustomAccent && $activeAccent === $aKey) ? 'checked' : '' ?> class="accent-brand-600">
                            </label>
                        <?php endforeach; ?>
                        <label class="flex items-center gap-3 p-3 rounded-xl border border-dark-border bg-dark-bg/60 cursor-pointer hover:border-brand-600 transition-all select-none col-span-2 sm:col-span-1">
                            <span class="w-4 h-4 rounded-full flex-shrink-0 border border-dark-border bg-brand-600" id="custom-accent-swatch"></span>
                            <span class="text-xs font-semibold text-white flex-1"><?= sanitize(__('admin.theme_editor.custom_hex')) ?></span>
                            <input type="radio" name="accent" value="custom" id="accent-radio-custom" <?= $isCustomAccent ? 'checked' : '' ?> class="accent-brand-600">
                        </label>
                    </div>
                    <div id="custom-hex-wrap" class="<?= $isCustomAccent ? '' : 'hidden' ?> pt-3">
                        <div class="flex items-center gap-2">
                            <input type="color" id="custom-hex-picker" value="<?= sanitize($customAccentHex) ?>" class="w-10 h-10 p-0 border border-dark-border rounded-lg bg-transparent cursor-pointer">
                            <input type="text" name="custom_accent_hex" id="custom-hex-text" value="<?= sanitize($customAccentHex) ?>" pattern="^#[0-9a-fA-F]{6}$" placeholder="<?= sanitize(__('admin.theme_editor.hex_placeholder')) ?>" class="admin-field flex-1 font-mono">
                        </div>
                    </div>
                </div>

                <div class="admin-panel">
                    <div class="admin-panel__header">
                        <div class="admin-panel__icon">
                            <i class="fa-solid fa-font"></i>
                        </div>
                        <h3 class="admin-panel__title"><?= sanitize(__('admin.theme_editor.layout_typography')) ?></h3>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div>
                            <label class="form-label"><?= sanitize(__('admin.theme_editor.content_density')) ?></label>
                            <select name="density" class="admin-select">
                                <option value="compact" <?= $activeDensity === 'compact' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.density_compact')) ?></option>
                                <option value="comfortable" <?= $activeDensity === 'comfortable' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.density_comfortable')) ?></option>
                                <option value="spacious" <?= $activeDensity === 'spacious' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.density_spacious')) ?></option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label"><?= sanitize(__('admin.theme_editor.font_scale')) ?></label>
                            <select name="font_scale" class="admin-select">
                                <option value="sm" <?= $activeFontScale === 'sm' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.font_scale_sm')) ?></option>
                                <option value="md" <?= $activeFontScale === 'md' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.font_scale_md')) ?></option>
                                <option value="lg" <?= $activeFontScale === 'lg' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.font_scale_lg')) ?></option>
                            </select>
                        </div>
                        <div>
                            <label class="form-label"><?= sanitize(__('admin.theme_editor.initial_optimization')) ?></label>
                            <select name="optimization_default" class="admin-select">
                                <option value="off" <?= $activeOptimization === 'off' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.optimization_off')) ?></option>
                                <option value="low" <?= $activeOptimization === 'low' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.optimization_low')) ?></option>
                                <option value="medium" <?= $activeOptimization === 'medium' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.optimization_medium')) ?></option>
                                <option value="high" <?= $activeOptimization === 'high' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.optimization_high')) ?></option>
                                <option value="auto" <?= $activeOptimization === 'auto' ? 'selected' : '' ?>><?= sanitize(__('admin.theme_editor.optimization_auto')) ?></option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="admin-panel">
                    <div class="admin-panel__header">
                        <div class="admin-panel__icon">
                            <i class="fa-solid fa-brush"></i>
                        </div>
                        <div class="flex-1 flex items-center justify-between">
                            <h3 class="admin-panel__title"><?= sanitize(__('admin.theme_editor.mode_colors_customization')) ?></h3>
                            <span class="text-xs text-dark-muted font-mono"><?= sanitize(__('admin.theme_editor.version_label', ['version' => $expectedVersion])) ?></span>
                        </div>
                    </div>
                    <div class="flex items-center gap-2 border-b border-dark-border pb-3" id="color-mode-tabs">
                        <?php foreach (array_keys($modes) as $m): ?>
                            <button type="button" class="color-mode-tab-btn px-3 py-1.5 rounded-lg text-xs font-bold <?= $m === $activeMode ? 'bg-brand-600 text-white' : 'bg-dark-bg text-dark-muted hover:text-white' ?>" data-mode="<?= $m ?>">
                                <span><?= strtoupper($m) ?></span>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <?php foreach (array_keys($modes) as $m): ?>
                        <div class="mode-color-pane space-y-3 <?= $m === $activeMode ? '' : 'hidden' ?> mt-4" id="mode-colors-<?= $m ?>">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <?php foreach ($colorTokenLabels as $tKey => $tLabel): ?>
                                    <?php $curVal = (string)($modeColors[$m][$tKey] ?? ($baseTokens[$m][$tKey] ?? '#000000')); ?>
                                    <div class="p-2.5 rounded-lg border border-dark-border bg-dark-bg/40">
                                        <div class="flex items-center justify-between mb-1">
                                            <span class="text-xs font-semibold text-white"><?= sanitize($tLabel) ?></span>
                                            <span class="text-[10px] font-mono text-dark-muted"><?= $tKey ?></span>
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <input type="color" value="<?= sanitize($curVal) ?>" class="token-color-picker w-7 h-7 p-0 border border-dark-border rounded bg-transparent cursor-pointer" data-target="input-<?= $m ?>-<?= sanitize(str_replace('--', '', $tKey)) ?>" aria-label="<?= sanitize($tLabel) ?>">
                                            <input type="text" name="mode_colors[<?= $m ?>][<?= $tKey ?>]" id="input-<?= $m ?>-<?= sanitize(str_replace('--', '', $tKey)) ?>" value="<?= sanitize($curVal) ?>" class="flex-1 bg-dark-bg border border-dark-border text-white text-xs px-2 py-1 rounded font-mono" aria-label="<?= sanitize($tLabel) ?>">
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="flex items-center justify-end gap-3 pt-2">
                    <button type="submit" class="admin-btn admin-btn--primary">
                        <i class="fa-solid fa-floppy-disk mr-1.5"></i>
                        <span><?= sanitize(__('admin.common.save')) ?></span>
                    </button>
                </div>
            </div>

            <div class="lg:col-span-5 sticky top-6 space-y-4">
                <div class="admin-panel">
                    <div class="admin-panel__header">
                        <div class="admin-panel__icon">
                            <i class="fa-solid fa-eye"></i>
                        </div>
                        <div class="flex-1 flex items-center justify-between">
                            <h3 class="admin-panel__title"><?= sanitize(__('admin.theme_editor.live_preview')) ?></h3>
                            <span id="preview-contrast-badge" class="px-2 py-0.5 rounded text-[10px] font-bold bg-emerald-500/15 text-emerald-400"><?= sanitize(__('admin.theme_editor.contrast_compliant')) ?></span>
                        </div>
                    </div>

                    <div id="theme-live-preview-box" class="rounded-xl border border-dark-border p-5 space-y-4 transition-all bg-dark-bg">
                        <div class="p-4 rounded-lg border border-dark-border transition-all bg-dark-surface" id="preview-card">
                            <div class="flex items-center gap-3 mb-3">
                                <div id="preview-avatar" class="w-10 h-10 rounded-full flex items-center justify-center font-bold text-sm text-white bg-brand-600">
                                    <span>M</span>
                                </div>
                                <div class="min-w-0 flex-1">
                                    <div class="text-xs font-bold text-white" id="preview-title"><?= sanitize(__('admin.theme_editor.preview_community_name')) ?></div>
                                    <div class="text-[11px] text-dark-muted" id="preview-subtitle"><?= sanitize(__('admin.theme_editor.preview_subtitle')) ?></div>
                                </div>
                            </div>
                            <p class="text-xs mb-3 leading-relaxed text-white" id="preview-paragraph">
                                <?= sanitize(__('admin.theme_editor.preview_description')) ?>
                            </p>
                            <div class="flex items-center gap-2">
                                <button type="button" id="preview-btn-primary" class="admin-btn admin-btn--primary text-xs py-1.5 px-3">
                                    <span><?= sanitize(__('admin.theme_editor.primary_button')) ?></span>
                                </button>
                                <button type="button" id="preview-btn-outline" class="admin-btn admin-btn--secondary text-xs py-1.5 px-3">
                                    <span><?= sanitize(__('admin.theme_editor.secondary_button')) ?></span>
                                </button>
                            </div>
                        </div>

                        <div class="p-3 rounded-lg border border-dark-border flex items-center justify-between gap-3 bg-dark-elevated" id="preview-input-wrap">
                            <span class="text-xs text-dark-muted" id="preview-input-text"><?= sanitize(__('admin.theme_editor.sample_search_placeholder')) ?></span>
                            <i class="fa-solid fa-magnifying-glass text-xs text-brand-600"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
