<?php

declare(strict_types=1);

?>
<!DOCTYPE html>
<html lang="<?= htmlspecialchars($locale) ?>" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title . ' | ' . $siteName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('css/tailwind.css')) ?>">
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('css/error-page.css')) ?>">
    <script src="<?= htmlspecialchars(asset('js/admin-theme-bootstrap.js')) ?>"></script>
</head>
<body class="bg-dark-bg text-white font-outfit min-h-screen flex items-center justify-center p-4 selection:bg-brand-600 selection:text-white relative overflow-x-hidden">
    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>
    <div id="raw-error-payload" class="hidden"><?= htmlspecialchars($rawPayload) ?></div>
    <?php if ($debugDetails !== null): ?>
        <div id="raw-trace-payload" class="hidden"><?= htmlspecialchars($debugDetails['raw']) ?></div>
    <?php endif; ?>
    <section class="error-card-container w-full max-w-2xl bg-dark-surface/90 border border-dark-border rounded-2xl p-6 sm:p-8 backdrop-blur-xl relative z-10 space-y-6">
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-dark-border pb-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-xl theme-brand-bg flex items-center justify-center text-white text-xl">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </div>
                <div>
                    <strong class="block text-white"><?= htmlspecialchars($siteName) ?></strong>
                    <span class="text-xs theme-brand-text"><?= htmlspecialchars(__('admin.error_page.handler_tag')) ?></span>
                </div>
            </div>
            <span class="px-3 py-1.5 rounded-xl bg-dark-bg border border-dark-border text-xs font-mono"><?= htmlspecialchars(__('admin.error_page.status_server', ['status' => $statusCode])) ?></span>
        </header>
        <div class="space-y-3">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <h1 class="text-xl sm:text-2xl font-extrabold text-white m-0"><?= htmlspecialchars($title) ?></h1>
                <span class="text-xs font-mono text-dark-muted"><?= htmlspecialchars($correlationId) ?></span>
            </div>
            <p class="p-4 rounded-xl bg-dark-bg border border-dark-border text-sm text-slate-200"><?= htmlspecialchars($message) ?></p>
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2 text-xs text-dark-muted">
                <span><?= htmlspecialchars(__('admin.error_page.timestamp')) ?>: <?= htmlspecialchars($timestamp) ?></span>
                <span><?= htmlspecialchars(__('admin.error_page.status_code')) ?>: <?= $statusCode ?></span>
                <span><?= htmlspecialchars(__('admin.error_page.request_uri')) ?>: <?= htmlspecialchars($requestUri) ?></span>
            </div>
        </div>
        <?php if ($debugDetails !== null): ?>
            <div class="rounded-xl bg-dark-bg border border-dark-border p-4 space-y-3">
                <button type="button" id="btn-toggle-trace" class="text-xs font-bold text-white flex items-center gap-2">
                    <i id="trace-chevron" class="fa-solid fa-chevron-down text-[10px]"></i>
                    <span><?= htmlspecialchars(__('admin.error_page.technical_details')) ?></span>
                </button>
                <div id="trace-container" class="hidden space-y-2 text-xs font-mono">
                    <code><?= htmlspecialchars($debugDetails['file']) ?>:<?= $debugDetails['line'] ?></code>
                    <pre class="max-h-64 overflow-auto whitespace-pre-wrap"><?= htmlspecialchars($debugDetails['trace']) ?></pre>
                </div>
            </div>
        <?php endif; ?>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <button type="button" data-error-action="reload" class="action-btn-retouched py-3 px-4 rounded-xl bg-dark-bg border border-dark-border text-white text-xs">
                <i class="fa-solid fa-rotate-right"></i> <?= htmlspecialchars(__('admin.error_page.refresh')) ?>
            </button>
            <a href="<?= htmlspecialchars($homeUrl) ?>" class="action-btn-retouched py-3 px-4 rounded-xl theme-brand-bg text-white text-xs text-center no-underline">
                <i class="fa-solid fa-house"></i> <?= htmlspecialchars(__('admin.error_page.back_to_home')) ?>
            </a>
            <button type="button" data-error-action="back" class="action-btn-retouched py-3 px-4 rounded-xl bg-dark-bg border border-dark-border text-white text-xs">
                <i class="fa-solid fa-arrow-left"></i> <?= htmlspecialchars(__('admin.error_page.previous_page')) ?>
            </button>
        </div>
        <nav class="flex items-center justify-center gap-2 pt-2 border-t border-dark-border/60" aria-label="<?= htmlspecialchars(__('admin.header.language_select')) ?>">
            <?php
            $languages = [
                'tr' => ['name' => 'Türkçe', 'code' => 'TR', 'flag' => asset('images/flags/tr.png'), 'fallback' => 'https://flagcdn.com/w40/tr.png'],
                'en' => ['name' => 'English', 'code' => 'EN', 'flag' => asset('images/flags/us.png'), 'fallback' => 'https://flagcdn.com/w40/us.png'],
                'de' => ['name' => 'Deutsch', 'code' => 'DE', 'flag' => asset('images/flags/de.png'), 'fallback' => 'https://flagcdn.com/w40/de.png'],
            ];
            foreach ($languages as $code => $langInfo):
                $isActive = ($locale === $code);
                $url = $localeUrls[$code] ?? '#';
            ?>
                <a href="<?= htmlspecialchars($url) ?>"
                   class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-xl text-xs font-semibold transition-all duration-200 no-underline <?= $isActive ? 'theme-brand-muted-bg theme-brand-text theme-brand-border border scale-105' : 'bg-dark-bg/60 text-slate-400 border border-dark-border/80 hover:bg-dark-bg hover:text-white hover:border-slate-600' ?>">
                    <img src="<?= htmlspecialchars($langInfo['flag']) ?>"
                         onerror="this.onerror=null;this.src='<?= htmlspecialchars($langInfo['fallback']) ?>';"
                         alt="<?= htmlspecialchars($langInfo['name']) ?>"
                         class="w-4 h-3 object-cover rounded-sm shadow-sm opacity-90 transition-opacity" />
                    <span><?= htmlspecialchars($langInfo['code']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </section>
    <?php include __DIR__ . '/../admin/partials/theme-customizer.php'; ?>
    <script src="<?= htmlspecialchars(asset('js/error-page.js')) ?>" defer></script>
</body>
</html>
