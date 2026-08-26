<?php
use App\View\ThemeManager;

$themeManager = new ThemeManager();
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
$customizerPartial = $themeManager->resolveTemplate('admin/partials/theme-customizer');
?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'tr') ?>" class="dark">
<head>
    <?php if (file_exists($headPartial)) include $headPartial; ?>
    <meta http-equiv="refresh" content="5;url=<?= htmlspecialchars($redirectUrl ?? admin_url()) ?>">
    <title><?= htmlspecialchars($pageTitle ?? __('admin.login.already_logged_in_title')) ?></title>
</head>
<body class="bg-dark-bg text-white font-outfit min-h-screen flex items-center justify-center p-4 selection:bg-brand-600 selection:text-white">

    <div class="fixed inset-0 pointer-events-none overflow-hidden">
        <div class="absolute -top-40 -left-40 w-96 h-96 bg-brand-600/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-emerald-600/10 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-md bg-dark-surface/90 border border-dark-border rounded-2xl shadow-2xl p-8 text-center backdrop-blur-xl relative z-10 space-y-6">
        
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-10 h-10 rounded-xl bg-brand-600 flex items-center justify-center text-white text-xl shadow-lg shadow-brand-600/30">
                <i class="fa-solid fa-fire"></i>
            </div>
            <div class="text-left">
                <span class="text-lg font-black tracking-wider uppercase block leading-tight text-white">MANUX</span>
                <span class="text-[9px] text-brand-400 font-bold tracking-widest uppercase block"><?= __('admin.common.admin_panel') ?></span>
            </div>
        </div>

        <div class="relative w-20 h-20 mx-auto flex items-center justify-center">
            <div class="absolute inset-0 bg-emerald-500/15 rounded-full animate-ping opacity-75"></div>
            <div class="w-20 h-20 rounded-full bg-emerald-500/10 border border-emerald-500/30 flex items-center justify-center shadow-inner relative z-10">
                <svg class="w-10 h-10 text-emerald-400" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                </svg>
            </div>
        </div>

        <div class="space-y-2">
            <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-dark-bg border border-dark-border text-xs text-dark-muted font-medium">
                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                <span><?= htmlspecialchars($userName ?? 'Admin User') ?></span>
            </div>
            <h1 class="text-xl font-bold text-white tracking-tight">
                <?= htmlspecialchars(__('admin.login.already_logged_in_title')) ?>
            </h1>
            <p class="text-xs text-dark-muted leading-relaxed px-2">
                <?= htmlspecialchars(__('admin.login.already_logged_in_desc')) ?>
            </p>
        </div>

        <div class="p-3 bg-dark-bg/60 border border-dark-border/80 rounded-xl text-xs text-dark-muted flex items-center justify-center gap-2">
            <svg class="w-4 h-4 text-brand-400 animate-spin" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"></path>
            </svg>
            <span id="countdown-text"><?= htmlspecialchars(str_replace(':seconds', '5', __('admin.login.redirecting_in'))) ?></span>
        </div>

        <div>
            <a href="<?= htmlspecialchars($redirectUrl ?? admin_url()) ?>" class="group w-full py-3 px-6 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs transition-all shadow-lg shadow-brand-600/25 flex items-center justify-center gap-2.5 no-underline cursor-pointer">
                <span><?= htmlspecialchars(__('admin.login.redirect_now')) ?></span>
                <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </a>
        </div>
    </div>

    <?php if (file_exists($customizerPartial)) include $customizerPartial; ?>

    <script src="<?= url('/assets/js/admin.js') ?>" defer></script>

    <script>
        (function() {
            let seconds = 5;
            const redirectUrl = "<?= htmlspecialchars($redirectUrl ?? admin_url()) ?>";
            const template = "<?= htmlspecialchars(__('admin.login.redirecting_in')) ?>";
            const countdownEl = document.getElementById('countdown-text');

            const timer = setInterval(() => {
                seconds--;
                if (countdownEl) {
                    countdownEl.textContent = template.replace(':seconds', seconds.toString());
                }
                if (seconds <= 0) {
                    clearInterval(timer);
                    window.location.href = redirectUrl;
                }
            }, 1000);
        })();
    </script>
</body>
</html>
