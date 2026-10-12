<?php

declare(strict_types=1);

if (!function_exists('plugin_active') || !plugin_active('data_saver')) {
    return;
}

$controlId = $controlId ?? ('ds-ctrl-' . bin2hex(random_bytes(4)));
?>
<div class="data-saver-control space-y-3"
     data-data-saver-container
     data-bulk-title="<?= sanitize((string)__('theme.data_saver.title')) ?>"
     data-blocked-template="<?= sanitize((string)__('theme.data_saver.blocked_count')) ?>"
     data-load-page-media="<?= sanitize((string)__('theme.data_saver.load_page_media')) ?>"
     data-image-load-tooltip="<?= sanitize((string)__('data_saver.image_load_tooltip')) ?>"
     data-media-label="<?= sanitize((string)__('data_saver.media_label')) ?>"
     id="<?= sanitize($controlId) ?>">
    <div class="data-saver-header-card">
        <div class="data-saver-header-card__lead">
            <div class="data-saver-header-card__icon" aria-hidden="true">
                <i class="fa-solid fa-gauge-high"></i>
            </div>
            <div class="data-saver-header-card__meta">
                <div class="data-saver-header-card__title">
                    <?= sanitize((string)__('theme.data_saver.title')) ?>
                </div>
                <div class="data-saver-header-card__subtitle">
                    <?= sanitize((string)__('theme.data_saver.effective_level')) ?>
                </div>
            </div>
        </div>
        <div class="data-saver-header-card__status">
            <span class="badge badge--primary data-saver-badge" data-saver-badge title="<?= sanitize((string)__('theme.data_saver.effective_level')) ?>">
                <?= sanitize((string)__('theme.data_saver.off')) ?>
            </span>
            <span class="badge badge--outline hidden data-saver-blocked-counter" data-saver-blocked-counter data-template="<?= sanitize((string)__('theme.data_saver.blocked_count')) ?>">
                0
            </span>
        </div>
    </div>

    <div class="data-saver-track-wrapper p-3 rounded-xl border border-border/70 bg-surface/40 backdrop-blur-sm space-y-3">
        <div class="perf-slider-container">
            <div class="perf-slider-track-wrap">
                <div class="data-saver-track-bg"></div>
                <div class="data-saver-track-fill" data-saver-track-fill></div>
                <input type="range" min="0" max="3" step="1" value="0"
                       id="data-saver-slider-<?= sanitize($controlId) ?>"
                       data-saver-slider
                       class="perf-slider data-saver-slider-native"
                       aria-label="<?= sanitize((string)__('theme.data_saver.title')) ?>" />
            </div>
            <div class="perf-slider-ticks" role="tablist">
                <button type="button" class="perf-slider-tick active" data-level-idx="0" data-level-key="off" role="tab" aria-label="<?= sanitize((string)__('theme.data_saver.off')) ?>">
                    <span class="perf-slider-tick__dot"></span>
                    <span class="perf-slider-tick__label"><?= sanitize((string)__('theme.data_saver.off')) ?></span>
                </button>
                <button type="button" class="perf-slider-tick" data-level-idx="1" data-level-key="low" role="tab" aria-label="<?= sanitize((string)__('theme.data_saver.low')) ?>">
                    <span class="perf-slider-tick__dot"></span>
                    <span class="perf-slider-tick__label"><?= sanitize((string)__('theme.data_saver.low')) ?></span>
                </button>
                <button type="button" class="perf-slider-tick" data-level-idx="2" data-level-key="medium" role="tab" aria-label="<?= sanitize((string)__('theme.data_saver.medium')) ?>">
                    <span class="perf-slider-tick__dot"></span>
                    <span class="perf-slider-tick__label"><?= sanitize((string)__('theme.data_saver.medium')) ?></span>
                </button>
                <button type="button" class="perf-slider-tick" data-level-idx="3" data-level-key="high" role="tab" aria-label="<?= sanitize((string)__('theme.data_saver.high')) ?>">
                    <span class="perf-slider-tick__dot"></span>
                    <span class="perf-slider-tick__label"><?= sanitize((string)__('theme.data_saver.high')) ?></span>
                </button>
            </div>
        </div>

        <div class="data-saver-status-card-container"
             data-saver-detail-card
             data-desc-off="<?= sanitize((string)__('theme.data_saver.desc_off')) ?>"
             data-desc-low="<?= sanitize((string)__('theme.data_saver.desc_low')) ?>"
             data-desc-medium="<?= sanitize((string)__('theme.data_saver.desc_medium')) ?>"
             data-desc-high="<?= sanitize((string)__('theme.data_saver.desc_high')) ?>"
             data-desc-auto="<?= sanitize((string)__('theme.data_saver.desc_auto')) ?>"
             data-label-off="<?= sanitize((string)__('theme.data_saver.off')) ?>"
             data-label-low="<?= sanitize((string)__('theme.data_saver.low')) ?>"
             data-label-medium="<?= sanitize((string)__('theme.data_saver.medium')) ?>"
             data-label-high="<?= sanitize((string)__('theme.data_saver.high')) ?>"
             data-label-auto="<?= sanitize((string)__('theme.data_saver.auto')) ?>">
            <?= render_status_card([
                'type' => 'neutral',
                'compact' => true,
                'motion' => true,
                'icon' => 'fa-solid fa-circle-check',
                'title' => (string)__('theme.data_saver.off'),
                'message' => (string)__('theme.data_saver.desc_off'),
                'class' => 'w-full',
            ]) ?>
        </div>
    </div>

    <div class="data-saver-auto-footer">
        <label class="data-saver-auto-footer__label">
            <input type="checkbox" id="data-saver-auto-<?= sanitize($controlId) ?>" data-saver-auto-check class="data-saver-auto-footer__checkbox" />
            <span class="data-saver-auto-footer__text"><?= sanitize((string)__('theme.data_saver.auto_connection')) ?></span>
        </label>
        <span class="data-saver-auto-footer__hint"><?= sanitize((string)__('theme.data_saver.desc_auto')) ?></span>
    </div>

    <div class="hidden" hidden aria-hidden="true">
        <input type="radio" name="data_saver_level_<?= sanitize($controlId) ?>" value="off" data-saver-radio />
        <input type="radio" name="data_saver_level_<?= sanitize($controlId) ?>" value="low" data-saver-radio />
        <input type="radio" name="data_saver_level_<?= sanitize($controlId) ?>" value="medium" data-saver-radio />
        <input type="radio" name="data_saver_level_<?= sanitize($controlId) ?>" value="high" data-saver-radio />
        <select id="data-saver-level-select-<?= sanitize($controlId) ?>" name="data_saver_level" data-saver-select>
            <option value="off"><?= sanitize((string)__('theme.data_saver.off')) ?></option>
            <option value="low"><?= sanitize((string)__('theme.data_saver.low')) ?></option>
            <option value="medium"><?= sanitize((string)__('theme.data_saver.medium')) ?></option>
            <option value="high"><?= sanitize((string)__('theme.data_saver.high')) ?></option>
            <option value="auto"><?= sanitize((string)__('theme.data_saver.auto')) ?></option>
        </select>
    </div>
</div>
