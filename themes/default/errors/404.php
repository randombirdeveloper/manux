<?php

declare(strict_types=1);

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($_SESSION['locale'] ?? 'tr') ?>" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle ?? __('messages.not_found_404')) ?></title>
    
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    
    
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer" />
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('css/error-page.css')) ?>">
    <script src="<?= htmlspecialchars(asset('js/admin-theme-bootstrap.js')) ?>"></script>
</head>
<body class="bg-dark-bg text-white font-outfit min-h-screen flex items-center justify-center p-4 selection:bg-brand-600 selection:text-white relative overflow-x-hidden">
    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>

    <div class="fixed inset-0 pointer-events-none overflow-hidden">
        <div class="absolute -top-40 -left-40 w-96 h-96 bg-brand-600/10 rounded-full blur-3xl"></div>
        <div class="absolute -bottom-40 -right-40 w-96 h-96 bg-indigo-600/10 rounded-full blur-3xl"></div>
    </div>

    <div class="w-full max-w-md bg-dark-surface/90 border border-dark-border rounded-2xl shadow-2xl p-8 text-center backdrop-blur-xl relative z-10 space-y-6">
        
        <div class="flex items-center justify-center gap-2.5">
            <div class="w-10 h-10 rounded-xl theme-brand-bg flex items-center justify-center text-white text-xl shadow-lg">
                <i class="fa-solid fa-fire"></i>
            </div>
            <div class="text-left">
                <span class="text-lg font-black tracking-wider uppercase block leading-tight text-white"><?= htmlspecialchars(strtoupper(defined('APP_NAME') ? APP_NAME : 'Manux'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="text-[9px] theme-brand-text font-bold tracking-widest uppercase block"><?= htmlspecialchars(__('messages.forum_platform'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        </div>

        <div class="relative w-20 h-20 mx-auto flex items-center justify-center">
            <div class="absolute inset-0 theme-brand-muted-bg rounded-full animate-ping opacity-75"></div>
            <div class="w-20 h-20 rounded-full theme-brand-muted-bg theme-brand-border border flex items-center justify-center shadow-inner relative z-10">
                <svg class="w-10 h-10 theme-brand-text" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                </svg>
            </div>
        </div>

        <div class="space-y-2">
            <span class="text-5xl font-black tracking-widest theme-brand-text block">404</span>
            <h1 class="text-xl font-bold text-white tracking-tight">
                <?= htmlspecialchars((string)($pageTitle ?? __('messages.not_found_404'))) ?>
            </h1>
            <p class="text-xs text-dark-muted leading-relaxed px-2">
                <?= nl2br(htmlspecialchars((string)($pageContent ?? __('messages.not_found')))) ?>
            </p>
        </div>

        <div class="pt-2">
            <a href="<?= htmlspecialchars(url('/')) ?>" class="group w-full py-3.5 px-6 rounded-xl theme-brand-bg theme-brand-bg-hover text-white font-semibold text-xs transition-all shadow-lg flex items-center justify-center gap-2.5 no-underline cursor-pointer">
                <span><?= htmlspecialchars(__('messages.forum_discussions')) ?></span>
                <svg class="w-4 h-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"></path>
                </svg>
            </a>
        </div>
        <div class="flex items-center gap-1 bg-dark-surface/60 border border-dark-border/40 rounded-xl p-1 shadow-inner" aria-label="<?= htmlspecialchars(__('admin.common.language_selection'), ENT_QUOTES, 'UTF-8') ?>">
            <?php
            $currentLocale = strtolower((string)($_GET['lang'] ?? $_SESSION['locale'] ?? $_COOKIE['locale'] ?? 'en'));
            $languages = [
                'tr' => ['name' => 'Türkçe', 'code' => 'TR', 'flag' => asset('images/flags/tr.png'), 'fallback' => 'https://flagcdn.com/w40/tr.png'],
                'en' => ['name' => 'English', 'code' => 'EN', 'flag' => asset('images/flags/us.png'), 'fallback' => 'https://flagcdn.com/w40/us.png'],
                'de' => ['name' => 'Deutsch', 'code' => 'DE', 'flag' => asset('images/flags/de.png'), 'fallback' => 'https://flagcdn.com/w40/de.png'],
            ];
            foreach ($languages as $code => $langInfo):
                $isActive = ($currentLocale === $code);
                $query = $_GET;
                $query['lang'] = $code;
                $url = '?' . http_build_query($query);
            ?>
                <a href="<?= htmlspecialchars($url) ?>"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all duration-200 no-underline <?= $isActive ? 'theme-brand-muted-bg theme-brand-text theme-brand-border border scale-105' : 'bg-dark-bg/60 text-slate-400 border border-dark-border/80 hover:bg-dark-bg hover:text-white hover:border-slate-600' ?>">
                    <img src="<?= htmlspecialchars($langInfo['flag']) ?>"
                         alt="<?= htmlspecialchars($langInfo['name']) ?>"
                         class="w-4 h-3 object-cover rounded-sm shadow-sm opacity-90 transition-opacity" />
                    <span><?= htmlspecialchars($langInfo['code']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <?php include __DIR__ . '/../admin/partials/theme-customizer.php'; ?>
    <script src="<?= htmlspecialchars(asset('js/error-page.js')) ?>" defer></script>
</body>
</html>
