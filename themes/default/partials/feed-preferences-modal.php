<?php

declare(strict_types=1);
?>
<div id="feed-preferences-modal" class="feed-modal" hidden aria-hidden="true" role="dialog" aria-labelledby="feed-modal-title">
  <div class="feed-modal__backdrop" data-modal-close></div>
  <div class="feed-modal__container">
    <div class="feed-modal__header">
      <h3 id="feed-modal-title" class="feed-modal__title">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        <?= sanitize((string)__('feeds.preferences_title')) ?>
      </h3>
      <button type="button" class="feed-modal__close" data-modal-close aria-label="<?= sanitize((string)__('feeds.cancel')) ?>"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
    </div>

    <form id="feed-preferences-form" class="feed-modal__body">
      <div class="feed-modal__field">
        <label class="feed-modal__label" for="feed-pref-ratio">
          <span><?= sanitize((string)__('feeds.discovery_ratio')) ?></span>
          <span id="feed-ratio-value" class="feed-modal__badge"><?= ($feedLocale ?? 'tr') === 'tr' ? '%30' : '30%' ?></span>
        </label>
        <p class="feed-modal__help"><?= sanitize((string)__('feeds.discovery_ratio_help')) ?></p>
        <div class="feed-slider-container">
          <div class="feed-slider-track-wrap">
            <div class="feed-track-bg"></div>
            <div class="feed-track-fill" id="feed-ratio-fill"></div>
            <input type="range" id="feed-pref-ratio" name="discovery_ratio" min="0.10" max="0.50" step="0.05" value="0.30" class="feed-pref-slider" aria-label="<?= sanitize((string)__('feeds.discovery_ratio')) ?>" />
          </div>
          <div class="feed-slider-ticks" role="group" aria-label="<?= sanitize((string)__('feeds.discovery_ratio')) ?>">
            <button type="button" class="feed-slider-tick" data-ratio-val="0.10" aria-label="<?= sanitize((string)__('feeds.ratio_focused')) ?>">
              <span class="feed-slider-tick__dot"></span>
              <span class="feed-slider-tick__label"><?= sanitize((string)__('feeds.ratio_focused')) ?></span>
            </button>
            <button type="button" class="feed-slider-tick active" data-ratio-val="0.30" aria-label="<?= sanitize((string)__('feeds.ratio_balanced')) ?>">
              <span class="feed-slider-tick__dot"></span>
              <span class="feed-slider-tick__label"><?= sanitize((string)__('feeds.ratio_balanced')) ?></span>
            </button>
            <button type="button" class="feed-slider-tick" data-ratio-val="0.50" aria-label="<?= sanitize((string)__('feeds.ratio_broad')) ?>">
              <span class="feed-slider-tick__dot"></span>
              <span class="feed-slider-tick__label"><?= sanitize((string)__('feeds.ratio_broad')) ?></span>
            </button>
          </div>
        </div>
      </div>

      <div class="feed-modal__field feed-modal__field--toggle">
        <div>
          <label class="feed-modal__label" for="feed-pref-learn"><?= sanitize((string)__('feeds.learn_from_behavior')) ?></label>
          <p class="feed-modal__help"><?= sanitize((string)__('feeds.learn_help')) ?></p>
        </div>
        <label class="feed-switch">
          <input type="checkbox" id="feed-pref-learn" name="learn_from_behavior" value="1" checked />
          <span class="feed-switch__slider"></span>
        </label>
      </div>

      <div class="feed-modal__field feed-modal__field--danger">
        <div>
          <label class="feed-modal__label"><?= sanitize((string)__('feeds.reset_learning')) ?></label>
          <p class="feed-modal__help"><?= sanitize((string)__('feeds.reset_learning_help')) ?></p>
        </div>
        <button type="button" id="feed-reset-learning-btn" class="feed-btn feed-btn--outline-danger" data-confirm-yes="<?= sanitize((string)__('feeds.confirm')) ?>" data-confirm-no="<?= sanitize((string)__('feeds.cancel')) ?>">
          <?= sanitize((string)__('feeds.reset_btn')) ?>
        </button>
      </div>

      <div class="feed-modal__footer">
        <button type="button" class="feed-btn feed-btn--secondary" data-modal-close><?= sanitize((string)__('feeds.cancel')) ?></button>
        <button type="submit" class="feed-btn feed-btn--primary"><?= sanitize((string)__('feeds.save_preferences')) ?></button>
      </div>
    </form>
  </div>
</div>
