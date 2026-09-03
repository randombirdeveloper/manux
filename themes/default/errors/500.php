<?php

declare(strict_types=1);

$rawErrorPayload = implode(PHP_EOL, [
    __('admin.error_page.status_code') . ': ' . $statusCode,
    __('admin.error_page.title_label') . ': ' . $title,
    __('admin.error_page.message_label') . ': ' . $message,
    __('admin.error_page.timestamp') . ': ' . $timestamp,
    __('admin.error_page.request_uri') . ': ' . $requestUri,
    __('admin.common.correlation_id') . ': ' . $correlationId,
]);
$rawTracePayload = $debugDetails !== null
    ? __('admin.error_page.file') . ': ' . $debugDetails['file'] . ':' . $debugDetails['line']
        . PHP_EOL . PHP_EOL . __('admin.error_page.technical_details') . ':' . PHP_EOL . $debugDetails['raw']
    : '';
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
    <div id="raw-error-payload" class="hidden"><?= htmlspecialchars($rawErrorPayload) ?></div>
    <?php if ($debugDetails !== null): ?>
        <div id="raw-trace-payload" class="hidden"><?= htmlspecialchars($rawTracePayload) ?></div>
    <?php endif; ?>

    <section class="error-card-container w-full max-w-2xl bg-dark-surface/90 border border-dark-border rounded-2xl p-6 sm:p-8 backdrop-blur-xl relative z-10 space-y-6 overflow-hidden">
        <!-- Hero Watermark -->
        <span class="error-hero-watermark" aria-hidden="true"><?= $statusCode ?></span>
        <!-- Header -->
        <header class="flex flex-wrap items-center justify-between gap-3 border-b border-dark-border pb-4 error-entrance error-entrance-delay-1 relative z-10">
            <div class="flex items-center gap-3">
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-red-500/10 border border-red-500/20 text-red-400 text-xs font-mono mb-4">
            <span class="w-2 h-2 rounded-full bg-red-500 animate-pulse"></span>
            <span><?= htmlspecialchars(__('admin.common.server_status'), ENT_QUOTES, 'UTF-8') ?>: <?= htmlspecialchars(__('admin.error_page.status_server', ['status' => 500]), ENT_QUOTES, 'UTF-8') ?></span>
        </div>
                    <strong class="block text-white font-bold tracking-wide"><?= htmlspecialchars($siteName) ?></strong>
                    <span class="text-xs theme-brand-text font-medium"><?= htmlspecialchars(__('admin.error_page.handler_tag')) ?></span>
                </div>
            </div>
            <span class="px-3.5 py-1.5 rounded-xl bg-rose-500/15 text-rose-400 border border-rose-500/30 text-xs font-mono font-bold uppercase tracking-wider flex items-center gap-2">
                <i class="fa-solid fa-triangle-exclamation text-rose-400 text-xs"></i>
                <span><?= htmlspecialchars(__('admin.error_page.status_server', ['status' => $statusCode])) ?></span>
            </span>
        </header>

        <!-- Error Summary Section -->
        <div class="space-y-3 error-entrance error-entrance-delay-2 relative z-10">
            <div class="flex items-center justify-between gap-3 flex-wrap">
                <h1 class="text-xl sm:text-2xl font-extrabold text-white m-0 tracking-tight flex items-center gap-2">
                    <i class="fa-solid fa-bug text-rose-400 text-lg"></i>
                    <span><?= htmlspecialchars($title) ?></span>
                </h1>
                <span class="text-xs font-mono text-dark-muted bg-dark-bg px-2.5 py-1 rounded-lg border border-dark-border" title="<?= htmlspecialchars(__('admin.common.correlation_id'), ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid fa-fingerprint text-[10px] text-brand-400 mr-1"></i><?= htmlspecialchars($correlationId) ?>
                </span>
            </div>

            <!-- Error Box with Copy Button -->
            <div class="p-4 rounded-xl bg-dark-bg border border-dark-border text-sm text-slate-200 flex items-start justify-between gap-3">
                <div class="flex-1 font-mono text-xs text-rose-300/90 leading-relaxed space-y-1">
                    <div class="font-bold text-white mb-1 flex items-center gap-1.5">
                        <i class="fa-solid fa-circle-info text-rose-400"></i> <?= htmlspecialchars(__('admin.error_page.error_summary')) ?>:
                    </div>
                    <div><?= htmlspecialchars($message) ?></div>
                </div>
                <button type="button" id="btn-copy-error" data-original-text="<?= htmlspecialchars(__('admin.error_page.copy')) ?>" data-copied-text="<?= htmlspecialchars(__('admin.error_page.copied')) ?>" class="px-3 py-1.5 rounded-lg bg-dark-surface border border-dark-border hover:bg-dark-hover text-dark-muted hover:text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition-all cursor-pointer flex-shrink-0 min-w-[96px]">
                    <i id="copy-icon" class="fa-solid fa-copy text-[11px]"></i>
                    <span id="copy-text"><?= htmlspecialchars(__('admin.error_page.copy')) ?></span>
                </button>
            </div>
        </div>

        <!-- Technical Stack Trace with Copy Button -->
        <?php if ($debugDetails !== null): ?>
            <div class="rounded-xl bg-dark-bg border border-dark-border p-4 space-y-3 error-entrance error-entrance-delay-3 relative z-10">
                <div class="flex items-center justify-between gap-2">
                    <button type="button" id="btn-toggle-trace" class="text-xs font-bold text-white flex items-center gap-2 cursor-pointer border-0 bg-transparent hover:text-brand-400 transition-colors">
                        <i id="trace-chevron" class="fa-solid fa-chevron-down text-[10px] text-brand-400 transition-transform"></i>
                        <span><?= htmlspecialchars(__('admin.error_page.technical_details')) ?></span>
                    </button>
                    <button type="button" id="btn-copy-trace" data-original-text="<?= htmlspecialchars(__('admin.error_page.copy')) ?>" data-copied-text="<?= htmlspecialchars(__('admin.error_page.copied')) ?>" class="px-3 py-1.5 rounded-lg bg-dark-surface border border-dark-border hover:bg-dark-hover text-dark-muted hover:text-white text-xs font-semibold flex items-center justify-center gap-1.5 transition-all cursor-pointer flex-shrink-0 min-w-[96px]">
                        <i id="copy-trace-icon" class="fa-solid fa-copy text-[10px]"></i>
                        <span id="copy-trace-text"><?= htmlspecialchars(__('admin.error_page.copy')) ?></span>
                    </button>
                </div>
                <div id="trace-container" class="hidden space-y-2 text-xs font-mono">
                    <div class="p-2.5 rounded-lg bg-black/40 border border-dark-border/60 text-brand-400 font-bold text-xs truncate flex items-center gap-2">
                        <i class="fa-solid fa-file-code text-xs text-brand-500"></i>
                        <span class="truncate"><?= htmlspecialchars($debugDetails['file']) ?>:<?= $debugDetails['line'] ?></span>
                    </div>
                    <pre class="max-h-64 overflow-auto whitespace-pre-wrap p-3 rounded-lg bg-black/50 text-slate-300 border border-dark-border/60 leading-relaxed select-all text-[11px]"><?= htmlspecialchars($debugDetails['trace']) ?></pre>
                </div>
            </div>
        <?php endif; ?>

        <!-- 3 Separate Metadata Containers (Placed Right Above Action Buttons) -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs font-mono select-none error-entrance error-entrance-delay-4 relative z-10">
            <!-- Card 1: Timestamp -->
            <div class="p-3.5 rounded-xl bg-dark-bg border border-dark-border flex items-center gap-3 hover:border-brand-600/40 transition-all cursor-pointer relative group/card" data-copyable-card data-copy-value="<?= htmlspecialchars($timestamp) ?>" title="<?= htmlspecialchars(__('admin.common.click_to_copy'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="w-8 h-8 rounded-lg bg-brand-600/15 text-brand-400 border border-brand-600/30 flex items-center justify-center text-sm flex-shrink-0 relative">
                    <i class="card-icon fa-solid fa-clock group-hover/card:opacity-0 transition-opacity"></i>
                    <i class="card-copy-icon fa-solid fa-copy absolute inset-0 m-auto flex items-center justify-center opacity-0 group-hover/card:opacity-100 text-brand-400 transition-opacity"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-dark-muted uppercase tracking-wider block"><?= htmlspecialchars(__('admin.error_page.timestamp')) ?></span>
                    <div class="text-[11px] font-semibold text-slate-200 mt-0.5 leading-snug break-words" title="<?= htmlspecialchars($timestamp) ?>"><?= htmlspecialchars($timestamp) ?></div>
                </div>
            </div>

            <!-- Card 2: Status Code -->
            <div class="p-3.5 rounded-xl bg-dark-bg border border-dark-border flex items-center gap-3 hover:border-amber-500/40 transition-all cursor-pointer relative group/card" data-copyable-card data-copy-value="<?= $statusCode ?> <?= htmlspecialchars(__('admin.common.server_status'), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(__('admin.common.click_to_copy'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="w-8 h-8 rounded-lg bg-amber-500/15 text-amber-400 border border-amber-500/30 flex items-center justify-center text-sm flex-shrink-0 relative">
                    <i class="card-icon fa-solid fa-shield-cat group-hover/card:opacity-0 transition-opacity"></i>
                    <i class="card-copy-icon fa-solid fa-copy absolute inset-0 m-auto flex items-center justify-center opacity-0 group-hover/card:opacity-100 text-amber-400 transition-opacity"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-bold text-dark-muted uppercase tracking-wider block"><?= htmlspecialchars(__('admin.error_page.status_code')) ?></span>
                    <div class="text-xs font-bold text-rose-400 mt-0.5"><?= $statusCode ?> <?= htmlspecialchars(__('admin.common.server_status'), ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            </div>

            <!-- Card 3: Request URI -->
            <div class="p-3.5 rounded-xl bg-dark-bg border border-dark-border flex items-center gap-3 hover:border-emerald-500/40 transition-all cursor-pointer relative group/card overflow-hidden min-w-0" data-copyable-card data-copy-value="<?= htmlspecialchars($requestUri) ?>" title="<?= htmlspecialchars(__('admin.common.click_to_copy'), ENT_QUOTES, 'UTF-8') ?>">
                <div class="w-8 h-8 rounded-lg bg-emerald-500/15 text-emerald-400 border border-emerald-500/30 flex items-center justify-center text-sm flex-shrink-0 relative shrink-0">
                    <i class="card-icon fa-solid fa-link group-hover/card:opacity-0 transition-opacity"></i>
                    <i class="card-copy-icon fa-solid fa-copy absolute inset-0 m-auto flex items-center justify-center opacity-0 group-hover/card:opacity-100 text-emerald-400 transition-opacity"></i>
                </div>
                <div class="min-w-0 flex-1 overflow-hidden">
                    <span class="text-[10px] font-bold text-dark-muted uppercase tracking-wider block"><?= htmlspecialchars(__('admin.error_page.request_uri')) ?></span>
                    <div class="text-[11px] font-semibold text-emerald-400 mt-0.5 leading-snug truncate font-mono max-w-full" title="<?= htmlspecialchars($requestUri) ?>"><?= htmlspecialchars($requestUri) ?></div>
                </div>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 error-entrance error-entrance-delay-5 relative z-10">
            <button type="button" data-error-action="reload" class="action-btn-retouched py-3 px-4 rounded-xl bg-dark-bg border border-dark-border text-white text-xs font-bold hover:bg-dark-hover transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-rotate-right text-brand-400"></i> <?= htmlspecialchars(__('admin.error_page.refresh')) ?>
            </button>
            <a href="<?= htmlspecialchars($homeUrl) ?>" class="action-btn-primary py-3 px-4 rounded-xl theme-brand-bg text-white text-xs font-bold text-center no-underline transition-all flex items-center justify-center gap-2">
                <i class="fa-solid fa-house text-white"></i> <span class="text-white font-bold"><?= htmlspecialchars(__('admin.error_page.back_to_home')) ?></span>
            </a>
            <button type="button" data-error-action="back" class="action-btn-retouched py-3 px-4 rounded-xl bg-dark-bg border border-dark-border text-white text-xs font-bold hover:bg-dark-hover transition-all flex items-center justify-center gap-2 cursor-pointer">
                <i class="fa-solid fa-arrow-left text-brand-400"></i> <?= htmlspecialchars(__('admin.error_page.previous_page')) ?>
            </button>
        </div>

        <!-- Footer Language Links -->
        <nav class="flex items-center justify-center gap-2 pt-2 border-t border-dark-border/60 error-entrance error-entrance-delay-6 relative z-10" aria-label="<?= htmlspecialchars(__('admin.header.language_select')) ?>">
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
                         alt="<?= htmlspecialchars($langInfo['name']) ?>"
                         class="w-4 h-3 object-cover rounded-sm opacity-90 transition-opacity" />
                    <span><?= htmlspecialchars($langInfo['code']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    </section>
    <?php include __DIR__ . '/../admin/partials/theme-customizer.php'; ?>
    <script src="<?= htmlspecialchars(asset('js/error-page.js')) ?>" defer></script>
</body>
</html>
