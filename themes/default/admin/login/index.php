<?php

declare(strict_types=1);

use App\Form\FormBuilder;

$themeManager = $themeManager ?? ($this instanceof \App\View\TemplateEngine ? $this->getThemeManager() : throw new \RuntimeException('ThemeManager not provided to template'));
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');
$siteName = (string)($siteName ?? __('admin.common.default_site_name'));
$siteDesc = (string)($siteDesc ?? '');
$siteKeywords = (string)($siteKeywords ?? '');
$siteAuthor = (string)($siteAuthor ?? '');

$loginForm = FormBuilder::create(route('admin.login.post'), 'POST')
    ->setSubmitLabel(__('admin.login.submit'))
    ->setSubmitClass('w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl flex items-center justify-center gap-2 transition-all shadow-lg shadow-brand-600/30 cursor-pointer')
    ->text('username', [
        'label' => __('admin.login.username_or_email'),
        'placeholder' => __('admin.login.username_placeholder'),
        'required' => true,
        'icon' => 'fa-user',
    ])
    ->password('password', [
        'label' => __('admin.login.password'),
        'placeholder' => __('admin.login.password_placeholder'),
        'required' => true,
        'icon' => 'fa-lock',
    ])
    ->checkbox('remember', [
        'label' => __('admin.login.remember'),
    ]);
?>
<!DOCTYPE html>
<html lang="<?= sanitize($_SESSION['locale'] ?? 'tr') ?>" class="dark">
<head>
    <?php \App\Core\FileLoader::include($headPartial, get_defined_vars()); ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased min-h-screen flex items-center justify-center p-4 relative overflow-hidden">

    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>

    <div class="w-full max-w-md space-y-8 relative z-10">
        <div class="text-center space-y-3">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-brand-600 border border-brand-600/40 text-white text-3xl shadow-xl shadow-brand-600/30">
                <i class="fa-solid fa-fire"></i>
            </div>
            <h1 class="text-3xl font-black text-white tracking-wider uppercase m-0"><?= sanitize($siteName) ?></h1>
            <p class="text-sm text-dark-muted m-0"><?= sanitize((string)$pageTitle) ?></p>
        </div>

        <div class="bg-dark-surface/90 backdrop-blur-xl border border-dark-border rounded-2xl p-8 shadow-2xl shadow-black/80 space-y-6">
            <?php if (!empty($error)): ?>
                <div data-swal-type="error" data-swal-title="<?= sanitize(__('messages.error.title')) ?>" data-swal-text="<?= sanitize($error) ?>" class="hidden"></div>
            <?php endif; ?>

            <?= $loginForm->render() ?>
        </div>

        <p class="text-center text-xs text-dark-muted">
            &copy; <?= date('Y') ?> <?= sanitize($siteName) ?> &mdash; <?= sanitize(__('admin.login.footer')) ?>
        </p>
    </div>

    <?php \App\Core\FileLoader::include($customizerPartial, get_defined_vars()); ?>

    <?php \App\View\Theme\StyleLoader::getInstance()->enqueue('admin_login_js'); ?>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(true) ?>
</body>
</html>
