<?php

declare(strict_types=1);

$duration = htmlspecialchars((string)($duration ?? '0'), ENT_QUOTES, 'UTF-8');
$peakMemory = htmlspecialchars((string)($peakMemory ?? '0'), ENT_QUOTES, 'UTF-8');
$queryCount = (int)($queryCount ?? 0);
$queryDuration = htmlspecialchars((string)($queryDuration ?? '0'), ENT_QUOTES, 'UTF-8');
$slowQueryCount = (int)($slowQueryCount ?? 0);
$nPlusOneCount = (int)($nPlusOneCount ?? 0);
$routeInfo = htmlspecialchars((string)($routeInfo ?? '-'), ENT_QUOTES, 'UTF-8');
?>
<div id="manux-debug-toolbar" class="debug-toolbar-container hidden" hidden data-debug-toolbar="true">
    <button type="button" id="debug-toolbar-trigger" class="debug-toolbar-trigger" aria-expanded="false" aria-controls="debug-toolbar-panel" aria-label="<?= htmlspecialchars(__('debug.toolbar.button'), ENT_QUOTES, 'UTF-8') ?>">
        <i class="fa-solid fa-bug debug-toolbar-trigger__icon" aria-hidden="true"></i>
        <span class="debug-toolbar-trigger__text"><?= htmlspecialchars(__('debug.toolbar.button'), ENT_QUOTES, 'UTF-8') ?></span>
        <span id="debug-toolbar-badge" class="debug-toolbar-trigger__badge <?= $queryCount > 0 ? 'debug-toolbar-trigger__badge--info' : 'debug-toolbar-trigger__badge--success' ?>"><?= $queryCount ?></span>
    </button>

    <div id="debug-toolbar-panel" class="debug-toolbar-panel" hidden role="region" aria-labelledby="debug-toolbar-panel-title">
        <div class="debug-toolbar-panel__header">
            <div class="debug-toolbar-panel__brand">
                <i class="fa-solid fa-bug debug-toolbar-panel__icon" aria-hidden="true"></i>
                <span id="debug-toolbar-panel-title" class="debug-toolbar-panel__title"><?= htmlspecialchars(__('debug.toolbar.title'), ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <button type="button" id="debug-toolbar-close" class="debug-toolbar-panel__close" data-action="close-debug-toolbar" aria-label="<?= htmlspecialchars(__('debug.toolbar.close'), ENT_QUOTES, 'UTF-8') ?>">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>

        <div class="debug-toolbar-panel__content">
            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= htmlspecialchars(__('debug.toolbar.request_time'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="debug-toolbar-panel__value" data-debug-field="duration"><?= htmlspecialchars($duration . ' ms', ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= htmlspecialchars(__('debug.toolbar.memory_usage'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="debug-toolbar-panel__value" data-debug-field="memory"><?= htmlspecialchars($peakMemory . ' MB', ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= htmlspecialchars(__('debug.toolbar.queries'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="debug-toolbar-panel__badge <?= $queryCount > 0 ? 'debug-toolbar-panel__badge--info' : 'debug-toolbar-panel__badge--success' ?>" data-debug-field="queries"><?= htmlspecialchars($queryCount . ' (' . $queryDuration . ' ms)', ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <div class="debug-toolbar-panel__row debug-toolbar-panel__row--slow <?= $slowQueryCount > 0 ? '' : 'hidden' ?>" data-debug-row="slow" <?= $slowQueryCount > 0 ? '' : 'hidden' ?>>
                <span class="debug-toolbar-panel__label"><?= htmlspecialchars(__('debug.toolbar.slow_queries'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="debug-toolbar-panel__badge debug-toolbar-panel__badge--warning" data-debug-field="slow-queries"><?= $slowQueryCount ?></span>
            </div>

            <div class="debug-toolbar-panel__row debug-toolbar-panel__row--nplusone <?= $nPlusOneCount > 0 ? '' : 'hidden' ?>" data-debug-row="nplusone" <?= $nPlusOneCount > 0 ? '' : 'hidden' ?>>
                <span class="debug-toolbar-panel__label"><?= htmlspecialchars(__('debug.toolbar.n_plus_one'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="debug-toolbar-panel__badge debug-toolbar-panel__badge--danger" data-debug-field="nplusone"><?= $nPlusOneCount ?></span>
            </div>

            <div class="debug-toolbar-panel__row">
                <span class="debug-toolbar-panel__label"><?= htmlspecialchars(__('debug.toolbar.route'), ENT_QUOTES, 'UTF-8') ?></span>
                <span class="debug-toolbar-panel__value debug-toolbar-panel__value--route" data-debug-field="route" title="<?= $routeInfo ?>"><?= $routeInfo ?></span>
            </div>
        </div>
    </div>
</div>
