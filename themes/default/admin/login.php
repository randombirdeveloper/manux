<?php
$themeManager = new \App\View\ThemeManager();
$headPartial = $themeManager->resolveTemplate('admin/partials/head');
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
            <h1 class="text-2xl font-bold text-white tracking-tight m-0">Admin Control Panel</h1>
            <p class="text-xs text-dark-muted m-0">Enterprise Administrative Authentication Portal</p>
        </div>

        <!-- Login Card -->
        <div class="bg-dark-surface border border-dark-border rounded-2xl p-8 shadow-2xl shadow-black/80 space-y-6">
            <?php if (!empty($error)): ?>
                <div class="p-4 bg-rose-500/15 border border-rose-500/30 rounded-xl text-rose-400 text-xs font-semibold flex items-center gap-3">
                    <i class="fa-solid fa-circle-exclamation text-base flex-shrink-0"></i>
                    <span><?= htmlspecialchars($error) ?></span>
                </div>
            <?php endif; ?>

            <form action="<?= route('admin.login.post') ?>" method="POST" class="space-y-5">
                <div>
                    <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted mb-2">Username or Email</label>
                    <div class="relative">
                        <i class="fa-solid fa-user absolute left-4 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
                        <input type="text" name="username" required autofocus placeholder="admin@example.com" class="w-full bg-dark-bg border border-dark-border rounded-xl py-3 pl-11 pr-4 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all">
                    </div>
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-xs font-bold uppercase tracking-wider text-dark-muted m-0">Password</label>
                        <span class="text-[11px] text-dark-muted font-mono">Protected Realm</span>
                    </div>
                    <div class="relative">
                        <i class="fa-solid fa-lock absolute left-4 top-1/2 -translate-y-1/2 text-dark-muted text-sm"></i>
                        <input type="password" name="password" required placeholder="••••••••" class="w-full bg-dark-bg border border-dark-border rounded-xl py-3 pl-11 pr-4 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all">
                    </div>
                </div>

                <div class="flex items-center justify-between text-xs pt-1">
                    <label class="flex items-center gap-2 cursor-pointer text-dark-muted hover:text-white">
                        <input type="checkbox" name="remember" class="w-4 h-4 rounded bg-dark-bg border-dark-border text-brand-600 focus:ring-brand-600">
                        <span>Remember admin session</span>
                    </label>
                </div>

                <button type="submit" class="w-full bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm py-3.5 px-4 rounded-xl shadow-lg shadow-brand-600/30 flex items-center justify-center gap-2 transition-all">
                    <i class="fa-solid fa-right-to-bracket"></i>
                    <span>Sign In to Admin Panel</span>
                </button>
            </form>
        </div>

        <!-- Footer Notice -->
        <p class="text-center text-xs text-dark-muted">
            &copy; <?= date('Y') ?> Enterprise Forum Framework — Secure Admin Portal
        </p>
    </div>
</body>
</html>
