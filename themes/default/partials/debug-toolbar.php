<?php

declare(strict_types=1);

$duration = sanitize((string)($duration ?? '0'));
$peakMemory = sanitize((string)($peakMemory ?? '0'));
$queryCount = (int)($queryCount ?? 0);
$queryDuration = sanitize((string)($queryDuration ?? '0'));
$slowQueryCount = (int)($slowQueryCount ?? 0);
$nPlusOneCount = (int)($nPlusOneCount ?? 0);
$routeInfo = sanitize((string)($routeInfo ?? '-'));
?>
<div id="manux-debug-toolbar" class="debug-toolbar-container hidden" hidden data-debug-toolbar="true">
    <button type="button" id="debug-toolbar-trigger" class="debug-toolbar-trigger" aria-expanded="false" aria-controls="debug-toolbar-panel" aria-label="<?= sanitize(__('debug.toolbar.button')) ?>">
        <i class="fa-solid fa-bug debug-toolbar-trigger__icon" aria-hidden="true"></i>
        <span class="debug-toolbar-trigger__text"><?= sanitize(__('debug.toolbar.button')) ?></span>
        <span id="debug-toolbar-badge" class="debug-toolbar-trigger__badge <?= $queryCount > 0 ? 'debug-toolbar-trigger__badge--info' : 'debug-toolbar-trigger__badge--success' ?>"><?= $queryCount ?></span>
    </button>

    <div id="debug-toolbar-panel" class="debug-toolbar-panel" hidden role="region" aria-labelledby="debug-toolbar-panel-title">
        <div class="debug-toolbar-panel__header">
            <div class="debug-toolbar-panel__brand">
                <i class="fa-solid fa-bug debug-toolbar-panel__icon" aria-hidden="true"></i>
                <span id="debug-toolbar-panel-title" class="debug-toolbar-panel__title"><?= sanitize(__('debug.toolbar.title')) ?></span>
            </div>
            <button type="button" id="debug-toolbar-close" class="debug-toolbar-panel__close" data-action="close-debug-toolbar" aria-label="<?= sanitize(__('debug.toolbar.close')) ?>">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="debug-toolbar-panel__content">
            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= sanitize(__('debug.toolbar.request_time')) ?></span>
                <span class="debug-toolbar-panel__value" data-debug-field="duration"><?= sanitize($duration . ' ms') ?></span>
            </div>

            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= sanitize(__('debug.toolbar.memory_usage')) ?></span>
                <span class="debug-toolbar-panel__value" data-debug-field="memory"><?= sanitize($peakMemory . ' MB') ?></span>
            </div>

            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= sanitize(__('debug.toolbar.queries')) ?></span>
                <span class="debug-toolbar-panel__badge <?= $queryCount > 0 ? 'debug-toolbar-panel__badge--info' : 'debug-toolbar-panel__badge--success' ?>" data-debug-field="queries"><?= sanitize($queryCount . ' (' . $queryDuration . ' ms)') ?></span>
            </div>

            <div class="debug-toolbar-panel__row debug-toolbar-panel__row--slow <?= $slowQueryCount > 0 ? '' : 'hidden' ?>" data-debug-row="slow" <?= $slowQueryCount > 0 ? '' : 'hidden' ?>>
                <span class="debug-toolbar-panel__label"><?= sanitize(__('debug.toolbar.slow_queries')) ?></span>
                <span class="debug-toolbar-panel__badge debug-toolbar-panel__badge--warning" data-debug-field="slow-queries"><?= $slowQueryCount ?></span>
            </div>

            <div class="debug-toolbar-panel__row debug-toolbar-panel__row--nplusone <?= $nPlusOneCount > 0 ? '' : 'hidden' ?>" data-debug-row="nplusone" <?= $nPlusOneCount > 0 ? '' : 'hidden' ?>>
                <span class="debug-toolbar-panel__label"><?= sanitize(__('debug.toolbar.n_plus_one')) ?></span>
                <span class="debug-toolbar-panel__badge debug-toolbar-panel__badge--danger" data-debug-field="nplusone"><?= $nPlusOneCount ?></span>
            </div>

            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= sanitize(__('debug.toolbar.route')) ?></span>
                <span class="debug-toolbar-panel__value debug-toolbar-panel__value--route" data-debug-field="route" title="<?= $routeInfo ?>"><?= $routeInfo ?></span>
            </div>
        </div>
    </div>
</div>
