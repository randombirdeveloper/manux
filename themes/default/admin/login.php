<?php
use App\Form\FormBuilder;
use App\View\ThemeManager;

$themeManager = new ThemeManager();
$headPartial = $themeManager->resolveTemplate('admin/partials/head');

$loginForm = FormBuilder::create(route('admin.login.post'), 'POST')
    ->setSubmitLabel(__('admin.login.submit'))
    ->setSubmitClass('w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl flex items-center justify-center gap-2 transition-all')
    ->text('username', [
        'label' => __('admin.login.username_or_email'),
        'placeholder' => 'admin@example.com',
        'required' => true,
        'icon' => 'fa-user',
    ])
    ->password('password', [
        'label' => __('admin.login.password'),
        'placeholder' => '••••••••',
        'required' => true,
        'icon' => 'fa-lock',
    ])
    ->checkbox('remember', [
        'label' => __('admin.login.remember'),
    ]);
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <?php if (file_exists($headPartial)) include $headPartial; ?>
</head>
<body class="bg-dark-bg text-dark-text font-outfit antialiased min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md space-y-8">
        <!-- Logo & Header -->
        <div class="text-center space-y-3">
            <div class="inline-flex items-center justify-center w-16 h-16 rounded-2xl bg-brand-600/15 border border-brand-600/40 text-brand-600 text-3xl shadow-xl shadow-brand-600/20">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
            <h1 class="text-2xl font-bold text-white tracking-tight m-0"><?= __('admin.login.title') ?></h1>
            <p class="text-xs text-dark-muted m-0"><?= __('admin.login.subtitle') ?></p>
        </div>

        <!-- Login Card via FormBuilder -->
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-8 shadow-2xl shadow-black/80 space-y-6">
            <?php if (!empty($error)): ?>
                <div class="p-4 bg-rose-500/15 border border-rose-500/30 rounded-xl text-rose-400 text-xs font-semibold flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation text-base flex-shrink-0"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <?= $loginForm->render() ?>
        </div>

        <!-- Footer Notice -->
        <p class="text-center text-xs text-dark-muted">
            &copy; <?= date('Y') ?> Enterprise Forum Framework — <?= __('admin.login.footer') ?>
        </p>
    </div>
</body>
</html>
