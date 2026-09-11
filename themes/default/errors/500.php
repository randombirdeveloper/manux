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
<html lang="<?= htmlspecialchars($locale) ?>" class="dark" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title . ' | ' . $siteName) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    <?= \App\View\Theme\StyleLoader::getInstance()->renderStyles() ?>
    <link rel="stylesheet" href="<?= htmlspecialchars(asset('css/error-page.css')) ?>">
    <script src="<?= htmlspecialchars(asset('js/admin-theme-bootstrap.js')) ?>"></script>
    <?= \App\View\Theme\StyleLoader::getInstance()->renderScripts(false) ?>
</head>
<body class="site-shell relative overflow-x-hidden">
    <canvas id="particles-canvas" class="fixed inset-0 pointer-events-none z-0"></canvas>
    <div id="raw-error-payload" class="hidden"><?= htmlspecialchars($rawErrorPayload) ?></div>
    <?php if ($debugDetails !== null): ?>
        <div id="raw-trace-payload" class="hidden"><?= htmlspecialchars($rawTracePayload) ?></div>
    <?php endif; ?>

    <div class="site-container error-page-wrapper">
        <section class="error-card-container">
            <span class="error-hero-watermark" aria-hidden="true"><?= $statusCode ?></span>
            <header class="error-card-header error-entrance error-entrance-delay-1">
                <div class="error-card-brand">
                    <div class="error-card-brand-icon error-icon-pulse">
                        <i class="fa-solid fa-triangle-exclamation"></i>
                    </div>
                    <div class="error-card-brand-text">
                        <strong><?= htmlspecialchars($siteName) ?></strong>
                        <span><?= htmlspecialchars(__('admin.error_page.handler_tag')) ?></span>
                    </div>
                </div>
                <span class="error-status-badge error-status-badge--danger">
                    <span class="w-2 h-2 rounded-full bg-danger animate-pulse"></span>
                    <i class="fa-solid fa-triangle-exclamation text-xs"></i>
                    <span><?= htmlspecialchars(__('admin.error_page.status_server', ['status' => $statusCode])) ?></span>
                </span>
            </header>

            <div class="error-summary-section error-entrance error-entrance-delay-2">
                <div class="error-title-row">
                    <h1 class="error-title">
                        <i class="fa-solid fa-bug text-danger"></i>
                        <span><?= htmlspecialchars($title) ?></span>
                    </h1>
                    <span class="error-code-tag" title="<?= htmlspecialchars(__('admin.common.correlation_id'), ENT_QUOTES, 'UTF-8') ?>">
                        <i class="fa-solid fa-fingerprint text-[10px] text-primary mr-1"></i><?= htmlspecialchars($correlationId) ?>
                    </span>
                </div>

                <div class="error-summary-box">
                    <div class="error-summary-box__content">
                        <div class="font-bold text-white mb-1 flex items-center gap-1.5">
                            <i class="fa-solid fa-circle-info text-danger"></i> <?= htmlspecialchars(__('admin.error_page.error_summary')) ?>:
                        </div>
                        <div><?= htmlspecialchars($message) ?></div>
                    </div>
                    <button type="button" id="btn-copy-error" data-original-text="<?= htmlspecialchars(__('admin.error_page.copy')) ?>" data-copied-text="<?= htmlspecialchars(__('admin.error_page.copied')) ?>" class="btn btn--secondary btn--sm">
                        <i id="copy-icon" class="fa-solid fa-copy text-[11px] mr-1"></i>
                        <span id="copy-text"><?= htmlspecialchars(__('admin.error_page.copy')) ?></span>
                    </button>
                </div>
            </div>

            <?php if ($debugDetails !== null): ?>
                <div class="error-trace-box error-entrance error-entrance-delay-3">
                    <div class="error-trace-box__header">
                        <button type="button" id="btn-toggle-trace" class="error-trace-box__toggle">
                            <i id="trace-chevron" class="fa-solid fa-chevron-down text-[10px] text-primary"></i>
                            <span><?= htmlspecialchars(__('admin.error_page.technical_details')) ?></span>
                        </button>
                        <button type="button" id="btn-copy-trace" data-original-text="<?= htmlspecialchars(__('admin.error_page.copy')) ?>" data-copied-text="<?= htmlspecialchars(__('admin.error_page.copied')) ?>" class="btn btn--secondary btn--sm">
                            <i id="copy-trace-icon" class="fa-solid fa-copy text-[10px] mr-1"></i>
                            <span id="copy-trace-text"><?= htmlspecialchars(__('admin.error_page.copy')) ?></span>
                        </button>
                    </div>
                    <div id="trace-container" class="hidden error-trace-box__container">
                        <div class="error-trace-box__file">
                            <i class="fa-solid fa-file-code text-xs text-primary"></i>
                            <span class="truncate"><?= htmlspecialchars($debugDetails['file']) ?>:<?= $debugDetails['line'] ?></span>
                        </div>
                        <pre class="error-trace-box__pre"><?= htmlspecialchars($debugDetails['trace']) ?></pre>
                    </div>
                </div>
            <?php endif; ?>

            <div class="error-info-grid error-entrance error-entrance-delay-4">
                <div class="error-info-card" data-copyable-card data-copy-value="<?= htmlspecialchars($timestamp) ?>" title="<?= htmlspecialchars(__('admin.common.click_to_copy'), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="error-info-card__icon">
                        <i class="card-icon fa-solid fa-clock"></i>
                        <i class="card-copy-icon fa-solid fa-copy absolute inset-0 m-auto flex items-center justify-center opacity-0 text-primary"></i>
                    </div>
                    <div class="error-info-card__content">
                        <span class="error-info-card__label"><?= htmlspecialchars(__('admin.error_page.timestamp')) ?></span>
                        <div class="error-info-card__value"><?= htmlspecialchars($timestamp) ?></div>
                    </div>
                </div>

                <div class="error-info-card" data-copyable-card data-copy-value="<?= $statusCode ?> <?= htmlspecialchars(__('admin.common.server_status'), ENT_QUOTES, 'UTF-8') ?>" title="<?= htmlspecialchars(__('admin.common.click_to_copy'), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="error-info-card__icon error-info-card__icon--warning">
                        <i class="card-icon fa-solid fa-shield-cat"></i>
                        <i class="card-copy-icon fa-solid fa-copy absolute inset-0 m-auto flex items-center justify-center opacity-0 text-warning"></i>
                    </div>
                    <div class="error-info-card__content">
                        <span class="error-info-card__label"><?= htmlspecialchars(__('admin.error_page.status_code')) ?></span>
                        <div class="error-info-card__value text-danger"><?= $statusCode ?> <?= htmlspecialchars(__('admin.common.server_status'), ENT_QUOTES, 'UTF-8') ?></div>
                    </div>
                </div>

                <div class="error-info-card" data-copyable-card data-copy-value="<?= htmlspecialchars($requestUri) ?>" title="<?= htmlspecialchars(__('admin.common.click_to_copy'), ENT_QUOTES, 'UTF-8') ?>">
                    <div class="error-info-card__icon error-info-card__icon--success">
                        <i class="card-icon fa-solid fa-link"></i>
                        <i class="card-copy-icon fa-solid fa-copy absolute inset-0 m-auto flex items-center justify-center opacity-0 text-success"></i>
                    </div>
                    <div class="error-info-card__content">
                        <span class="error-info-card__label"><?= htmlspecialchars(__('admin.error_page.request_uri')) ?></span>
                        <div class="error-info-card__value text-success"><?= htmlspecialchars($requestUri) ?></div>
                    </div>
                </div>
            </div>

            <div class="error-actions-grid error-entrance error-entrance-delay-5">
                <button type="button" data-error-action="reload" class="btn btn--outline">
                    <i class="fa-solid fa-rotate-right text-primary mr-1"></i> <?= htmlspecialchars(__('admin.error_page.refresh')) ?>
                </button>
                <a href="<?= htmlspecialchars($homeUrl) ?>" class="btn btn--primary">
                    <i class="fa-solid fa-house mr-1"></i> <span><?= htmlspecialchars(__('admin.error_page.back_to_home')) ?></span>
                </a>
                <button type="button" data-error-action="back" class="btn btn--outline">
                    <i class="fa-solid fa-arrow-left text-primary mr-1"></i> <?= htmlspecialchars(__('admin.error_page.previous_page')) ?>
                </button>
            </div>

            <nav class="error-lang-switcher error-entrance error-entrance-delay-6" aria-label="<?= htmlspecialchars(__('admin.header.language_select')) ?>">
                <?php
                $languages = supported_languages($locale);
                foreach ($languages as $langInfo):
                    $isActive = !empty($langInfo['is_active']);
                    $url = $localeUrls[$langInfo['code']] ?? $langInfo['url'];
                ?>
                    <a href="<?= htmlspecialchars($url) ?>"
                       class="btn btn--sm <?= $isActive ? 'btn--primary' : 'btn--outline' ?>">
                        <img src="<?= htmlspecialchars($langInfo['flag']) ?>"
                             alt="<?= htmlspecialchars($langInfo['name']) ?>"
                             class="w-4 h-3 object-cover rounded-sm opacity-90 mr-1" />
                        <span><?= htmlspecialchars($langInfo['label']) ?></span>
                    </a>
                <?php endforeach; ?>
            </nav>
        </section>
    </div>
    <?php \App\View\ViewRenderer::include(__DIR__ . '/../partials/theme-customizer.php', get_defined_vars()); ?>
    <script src="<?= htmlspecialchars(asset('js/error-page.js')) ?>" defer></script>
</body>
</html>
