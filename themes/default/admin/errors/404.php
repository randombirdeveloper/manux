<?php

declare(strict_types=1);

$settingsManager = new \App\Settings\SettingsSchemaManager();
$defaultMode = (string)($settingsManager->getSetting('theme_mode', 'dark'));
$defaultAccent = (string)($settingsManager->getSetting('theme_accent', 'crimson'));
$safeAccentClass = in_array($defaultAccent, ['crimson', 'emerald', 'indigo', 'amber', 'cyan'], true) ? 'accent-' . $defaultAccent : '';
?>
<!DOCTYPE html>
<html lang="<?= sanitize($_SESSION['locale'] ?? 'tr') ?>" class="<?= $defaultMode === 'light' ? 'light' : 'dark' ?> <?= $safeAccentClass ?>" data-theme="<?= sanitize($defaultMode) ?>" data-theme-accent="<?= sanitize($defaultAccent) ?>" data-default-mode="<?= sanitize($defaultMode) ?>" data-default-accent="<?= sanitize($defaultAccent) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= sanitize($pageTitle ?? __('admin.login.not_found_title')) ?></title>
    <?php \App\View\Theme\StyleLoader::getInstance()->loadDefaults('admin'); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="bg-dark-bg text-white font-outfit min-h-screen flex items-center justify-center p-4 selection:bg-brand-600 selection:text-white">
    <div class="fixed inset-0 pointer-events-none overflow-hidden">
        <div class="absolute -top-40 -left-40 w-96 h-96 bg-brand-600/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-amber-500/10 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-lg bg-dark-surface/90 border border-dark-border rounded-2xl shadow-2xl p-8 text-center backdrop-blur-xl relative z-10 space-y-6">
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-10 h-10 rounded-xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30">
                <i class="fa-solid fa-fire"></i>
            </div>
            <div class="text-left">
                <span class="text-lg font-black tracking-wider uppercase block leading-tight text-white"><?= sanitize(strtoupper(defined('APP_NAME') ? APP_NAME : 'Manux')) ?></span>
                <span class="text-[9px] text-brand-400 font-bold tracking-widest uppercase block"><?= sanitize(__('admin.common.admin_panel')) ?></span>
            </div>
        </div>

        <div class="relative w-24 h-24 mx-auto flex items-center justify-center">
            <div class="absolute inset-0 bg-brand-600/15 rounded-full animate-ping opacity-75"></div>
            <div class="w-24 h-24 rounded-full bg-brand-600/10 border border-brand-600/30 flex items-center justify-center shadow-inner relative z-10">
                <svg class="w-12 h-12 text-brand-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path>
                </svg>
            </div>
        </div>

        <div class="space-y-2">
            <span class="text-5xl font-black tracking-widest text-transparent bg-clip-text bg-gradient-to-r from-brand-500 via-rose-500 to-amber-500 block">404</span>
            <h1 class="text-xl font-bold text-white tracking-tight">
                <?= sanitize(__('admin.login.not_found_title')) ?>
            </h1>
            <p class="text-xs text-dark-muted leading-relaxed px-4">
                <?= sanitize(__('admin.login.not_found_desc')) ?>
            </p>
        </div>

        <div class="pt-2 border-t border-dark-border/80 space-y-3">
            <span class="text-[11px] font-semibold text-dark-muted uppercase tracking-wider block">
                <?= sanitize(__('admin.login.quick_links')) ?>
            </span>
            <div class="grid grid-cols-3 gap-2">
                <a href="<?= sanitize(route('admin.topics')) ?>" class="px-3 py-2 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/40 text-xs font-semibold text-dark-muted hover:text-white transition-all flex items-center justify-center gap-1.5 no-underline">
                    <i class="fa-solid fa-comments text-[10px] text-brand-400"></i>
                    <span><?= sanitize(__('admin.nav.topics')) ?></span>
                </a>
                <a href="<?= sanitize(route('admin.categories')) ?>" class="px-3 py-2 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/40 text-xs font-semibold text-dark-muted hover:text-white transition-all flex items-center justify-center gap-1.5 no-underline">
                    <i class="fa-solid fa-folder-tree text-[10px] text-brand-400"></i>
                    <span><?= sanitize(__('admin.nav.categories')) ?></span>
                </a>
                <a href="<?= sanitize(route('admin.settings')) ?>" class="px-3 py-2 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/40 text-xs font-semibold text-dark-muted hover:text-white transition-all flex items-center justify-center gap-1.5 no-underline">
                    <i class="fa-solid fa-gear text-[10px] text-brand-400"></i>
                    <span><?= sanitize(__('admin.nav.settings')) ?></span>
                </a>
            </div>
        </div>

        <div class="pt-2">
            <a href="<?= sanitize(route('admin.dashboard')) ?>" class="group w-full py-3.5 px-6 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs transition-all shadow-lg shadow-brand-600/25 flex items-center justify-center gap-2.5 no-underline cursor-pointer">
                <span><?= sanitize(__('admin.login.back_to_dashboard')) ?></span>
                <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </a>
        </div>
    </div>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
