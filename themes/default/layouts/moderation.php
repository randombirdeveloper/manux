<?php

declare(strict_types=1);

$siteName = (string)($siteName ?? __('moderation.panel_title'));
$siteDesc = (string)($siteDesc ?? '');
$activeRoute = (string)($activeRoute ?? 'moderation.dashboard');

$swalSuccess = $flash?->get('success') ?? null;
$swalError = $flash?->get('error') ?? null;
?>
<!DOCTYPE html>
<html lang="<?= sanitize($_SESSION['locale'] ?? $locale ?? 'tr') ?>" class="dark" hidden>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="<?= sanitize($siteDesc) ?>">
    <meta name="csrf-token" content="<?= sanitize(\App\Http\Middlewares\CsrfMiddleware::getToken()) ?>">
    <meta data-swal-config
          data-swal-ok="<?= sanitize(__('admin.common.ok')) ?>"
          data-swal-cancel="<?= sanitize(__('admin.common.cancel')) ?>"
          data-swal-confirm-yes="<?= sanitize(__('admin.common.confirm_yes')) ?>"
          data-swal-confirm-no="<?= sanitize(__('admin.common.confirm_no')) ?>"
          data-swal-success="<?= sanitize(__('admin.common.success')) ?>"
          data-swal-error="<?= sanitize(__('admin.common.error')) ?>">
    <title><?= sanitize(($pageTitle ?? __('moderation.panel_title')) . ' | ' . $siteName) ?></title>
    <?= \App\View\Theme\StyleLoader::getInstance()->setScope('admin')->enqueueModeration()->renderStyles() ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased">
    <div class="flex min-h-screen bg-dark-bg relative overflow-x-hidden">
        <aside class="w-64 bg-dark-surface border-r border-dark-border flex flex-col shrink-0">
            <div class="h-16 flex items-center px-6 border-b border-dark-border gap-3">
                <i class="fa-solid fa-shield-halved text-indigo-500 text-xl"></i>
                <span class="font-bold text-lg text-white tracking-wide"><?= sanitize(__('moderation.panel_title')) ?></span>
            </div>
            <nav class="flex-1 px-4 py-4 space-y-1">
                <a href="<?= route('moderation.dashboard') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition <?= $activeRoute === 'moderation.dashboard' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white hover:bg-dark-hover' ?>">
                    <i class="fa-solid fa-gauge-high w-5 text-center"></i>
                    <span><?= sanitize(__('moderation.dashboard')) ?></span>
                </a>
                <a href="<?= route('moderation.threads') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition <?= $activeRoute === 'moderation.threads' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white hover:bg-dark-hover' ?>">
                    <i class="fa-solid fa-newspaper w-5 text-center"></i>
                    <span><?= sanitize(__('moderation.threads')) ?></span>
                </a>
                <a href="<?= route('moderation.posts') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition <?= $activeRoute === 'moderation.posts' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white hover:bg-dark-hover' ?>">
                    <i class="fa-solid fa-comments w-5 text-center"></i>
                    <span><?= sanitize(__('moderation.posts')) ?></span>
                </a>
                <a href="<?= route('moderation.reports') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition <?= $activeRoute === 'moderation.reports' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white hover:bg-dark-hover' ?>">
                    <i class="fa-solid fa-triangle-exclamation w-5 text-center"></i>
                    <span><?= sanitize(__('moderation.reports')) ?></span>
                </a>
                <a href="<?= route('moderation.warnings') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition <?= $activeRoute === 'moderation.warnings' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white hover:bg-dark-hover' ?>">
                    <i class="fa-solid fa-circle-exclamation w-5 text-center"></i>
                    <span><?= sanitize(__('moderation.warnings')) ?></span>
                </a>
                <a href="<?= route('moderation.bans') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition <?= $activeRoute === 'moderation.bans' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white hover:bg-dark-hover' ?>">
                    <i class="fa-solid fa-ban w-5 text-center"></i>
                    <span><?= sanitize(__('moderation.bans')) ?></span>
                </a>
                <a href="<?= route('moderation.audit') ?>" class="flex items-center gap-3 px-3 py-2.5 rounded-lg text-sm font-medium transition <?= $activeRoute === 'moderation.audit' ? 'bg-indigo-600 text-white' : 'text-slate-400 hover:text-white hover:bg-dark-hover' ?>">
                    <i class="fa-solid fa-clock-rotate-left w-5 text-center"></i>
                    <span><?= sanitize(__('moderation.audit')) ?></span>
                </a>
            </nav>
            <div class="p-4 border-t border-dark-border">
                <a href="/" class="flex items-center gap-2 text-sm text-slate-400 hover:text-white transition">
                    <i class="fa-solid fa-arrow-left"></i>
                    <span><?= sanitize(__('moderation.return_to_site')) ?></span>
                </a>
            </div>
        </aside>
        <div class="flex-1 flex flex-col min-w-0 min-h-screen">
            <header class="h-16 bg-dark-surface border-b border-dark-border px-6 flex items-center justify-between">
                <div class="flex items-center gap-4">
                    <h1 class="text-lg font-bold text-white"><?= sanitize($pageTitle ?? __('moderation.panel_title')) ?></h1>
                </div>
                <div class="flex items-center gap-4 text-sm text-slate-300">
                    <a href="/" class="px-3 py-1.5 rounded-md bg-dark-hover text-slate-300 hover:text-white transition">
                        <i class="fa-solid fa-globe mr-1.5"></i> <?= sanitize(__('moderation.return_to_site')) ?>
                    </a>
                </div>
            </header>
            <main class="flex-1 p-6 bg-dark-bg min-w-0" id="main-content">
                <?php if (!empty($swalSuccess)): ?>
                    <div data-swal-type="success" data-swal-toast="true" data-swal-title="<?= sanitize(__('admin.common.success')) ?>" data-swal-text="<?= sanitize(is_array($swalSuccess) ? implode(' ', $swalSuccess) : $swalSuccess) ?>" class="hidden"></div>
                <?php endif; ?>
                <?php if (!empty($swalError)): ?>
                    <div data-swal-type="error" data-swal-title="<?= sanitize(__('admin.common.error')) ?>" data-swal-text="<?= sanitize(is_array($swalError) ? implode(' ', $swalError) : $swalError) ?>" class="hidden"></div>
                <?php endif; ?>
                <?php load_content(); ?>
            </main>
        </div>
    </div>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
