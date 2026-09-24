<?php

declare(strict_types=1);

$themeModeId = $themeModeId ?? 'theme-toggle';
$menuId = $menuId ?? 'theme-mode-menu';
$activeThemeMode = (string)($themeMode ?? ($_COOKIE['theme_mode'] ?? ($_SESSION['theme_mode'] ?? 'dark')));
if (!in_array($activeThemeMode, ['midnight', 'dark', 'light', 'ocean'], true)) {
    $activeThemeMode = 'dark';
}
$modeIconClass = match ($activeThemeMode) {
    'midnight' => 'fa-moon',
    'light' => 'fa-sun',
    'ocean' => 'fa-cloud-rain',
    default => 'fa-cloud',
};
?>
<div class="theme-mode-wrap relative inline-flex items-center">
    <button type="button" id="<?= sanitize($themeModeId) ?>" class="theme-toggle" aria-label="<?= sanitize((string)__('theme.header.toggle_theme')) ?>" aria-haspopup="true" aria-expanded="false" data-theme-toggle>
        <i class="fa-solid <?= $modeIconClass ?> text-xs" aria-hidden="true" data-theme-mode-icon></i>
    </button>
    <button type="button" class="theme-mode-arrow-btn" aria-label="<?= sanitize((string)__('theme.header.toggle_theme')) ?>" aria-haspopup="true" aria-expanded="false" data-theme-mode-arrow>
        <i class="fa-solid fa-chevron-down text-[8px]" aria-hidden="true"></i>
    </button>
    <div class="theme-mode-dropdown hidden" role="menu" aria-label="<?= sanitize((string)__('theme.header.toggle_theme')) ?>" id="<?= sanitize($menuId) ?>">
        <button type="button" class="theme-mode-option <?= $activeThemeMode === 'midnight' ? 'active' : '' ?>" role="menuitemradio" data-mode="midnight" aria-checked="<?= $activeThemeMode === 'midnight' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-moon text-xs" aria-hidden="true"></i>
            <span><?= sanitize((string)__('theme.customizer.mode_midnight')) ?></span>
        </button>
        <button type="button" class="theme-mode-option <?= $activeThemeMode === 'dark' ? 'active' : '' ?>" role="menuitemradio" data-mode="dark" aria-checked="<?= $activeThemeMode === 'dark' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-cloud text-xs" aria-hidden="true"></i>
            <span><?= sanitize((string)__('theme.customizer.mode_dark')) ?></span>
        </button>
        <button type="button" class="theme-mode-option <?= $activeThemeMode === 'light' ? 'active' : '' ?>" role="menuitemradio" data-mode="light" aria-checked="<?= $activeThemeMode === 'light' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-sun text-xs" aria-hidden="true"></i>
            <span><?= sanitize((string)__('theme.customizer.mode_light')) ?></span>
        </button>
        <button type="button" class="theme-mode-option <?= $activeThemeMode === 'ocean' ? 'active' : '' ?>" role="menuitemradio" data-mode="ocean" aria-checked="<?= $activeThemeMode === 'ocean' ? 'true' : 'false' ?>">
            <i class="fa-solid fa-cloud-rain text-xs" aria-hidden="true"></i>
            <span><?= sanitize((string)__('theme.customizer.mode_ocean')) ?></span>
        </button>
    </div>
</div>
