<?php

declare(strict_types=1);
?>
<div id="feed-preferences-modal" class="feed-modal" hidden aria-hidden="true" role="dialog" aria-labelledby="feed-modal-title">
  <div class="feed-modal__backdrop" data-modal-close></div>
  <div class="feed-modal__container">
    <div class="feed-modal__header">
      <h3 id="feed-modal-title" class="feed-modal__title">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        <?= sanitize((string)__('feeds.preferences_title', [], 'Keşif Akışı Tercihleri')) ?>
      </h3>
      <button type="button" class="feed-modal__close" data-modal-close aria-label="<?= sanitize((string)__('admin.common.close', [], 'Kapat')) ?>"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg></button>
    </div>

    <form id="feed-preferences-form" class="feed-modal__body">
      <div class="feed-modal__field">
        <label class="feed-modal__label" for="feed-pref-ratio">
          <span><?= sanitize((string)__('feeds.discovery_ratio', [], 'Keşif Oranı')) ?></span>
          <span id="feed-ratio-value" class="feed-modal__badge">%30</span>
        </label>
        <p class="feed-modal__help"><?= sanitize((string)__('feeds.discovery_ratio_help', [], 'Akışınızda tanıdık ilgi alanlarınız dışındaki yeni konuların ne sıklıkla yer alacağını belirleyin.')) ?></p>
        <input type="range" id="feed-pref-ratio" name="discovery_ratio" min="0.10" max="0.50" step="0.05" value="0.30" class="feed-modal__range" />
        <div class="feed-modal__range-ticks">
          <span><?= sanitize((string)__('feeds.ratio_focused', [], '%10 (Odaklı)')) ?></span>
          <span><?= sanitize((string)__('feeds.ratio_balanced', [], '%30 (Dengeli)')) ?></span>
          <span><?= sanitize((string)__('feeds.ratio_broad', [], '%50 (Geniş Keşif)')) ?></span>
        </div>
      </div>

      <div class="feed-modal__field feed-modal__field--toggle">
        <div>
          <label class="feed-modal__label" for="feed-pref-learn"><?= sanitize((string)__('feeds.learn_from_behavior', [], 'Davranıştan Öğrenme')) ?></label>
          <p class="feed-modal__help"><?= sanitize((string)__('feeds.learn_help', [], 'Okuma süresi, beğeniler ve etkileşimlerinize göre ilgi alanlarınızı otomatik optimize eder.')) ?></p>
        </div>
        <label class="feed-switch">
          <input type="checkbox" id="feed-pref-learn" name="learn_from_behavior" value="1" checked />
          <span class="feed-switch__slider"></span>
        </label>
      </div>

      <div class="feed-modal__field feed-modal__field--danger">
        <div>
          <label class="feed-modal__label"><?= sanitize((string)__('feeds.reset_learning', [], 'Öğrenilmiş Tercihleri Sıfırla')) ?></label>
          <p class="feed-modal__help"><?= sanitize((string)__('feeds.reset_learning_help', [], 'Geçmiş davranış ve okuma alışkanlıklarınızdan türetilen puanları temizler.')) ?></p>
        </div>
        <button type="button" id="feed-reset-learning-btn" class="feed-btn feed-btn--outline-danger">
          <?= sanitize((string)__('feeds.reset_btn', [], 'Sıfırla')) ?>
        </button>
      </div>

      <div class="feed-modal__footer">
        <button type="button" class="feed-btn feed-btn--secondary" data-modal-close><?= sanitize((string)__('admin.common.cancel', [], 'İptal')) ?></button>
        <button type="submit" class="feed-btn feed-btn--primary"><?= sanitize((string)__('feeds.save_preferences', [], 'Tercihleri Kaydet')) ?></button>
      </div>
    </form>
  </div>
</div>
