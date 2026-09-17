<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
  ->enqueue('discovery_feed_css')
  ->enqueue('discovery_feed_js');

$items = $feed_items ?? [];
$nextCursor = $next_cursor ?? null;
$hasMore = $has_more ?? false;
$sessionId = $session_id ?? '';
$userId = $current_user_id ?? 0;
$homeUrl = function_exists('route') ? route('forum.index') : '/';
$cssUrl = function_exists('theme_asset') ? theme_asset('css/discovery-feed.css') : '/assets/css/discovery-feed.css';
$jsUrl = function_exists('theme_asset') ? theme_asset('js/discovery-feed.js') : '/assets/js/discovery/discovery-feed.js';
$feedI18nJson = json_encode(function_exists('__') ? [
    'error_load' => __('feeds.js.error_load', [], 'Akış verisi yüklenemedi.'),
    'confirm_reset' => __('feeds.js.confirm_reset', [], 'Öğrenilmiş tercihlerinizi sıfırlamak istediğinize emin misiniz?'),
    'reset_success' => __('feeds.js.reset_success', [], 'Öğrenilmiş tercihleriniz başarıyla sıfırlandı.'),
    'reset_error' => __('feeds.js.reset_error', [], 'Sıfırlama sırasında hata oluştu.'),
    'save_error' => __('feeds.js.save_error', [], 'Tercihler kaydedilirken hata oluştu.'),
    'guest' => __('feeds.guest', [], 'Misafir'),
    'general_category' => __('feeds.general_category', [], 'Genel'),
    'continue_reading' => __('feeds.continue_reading', [], 'Devamını Oku'),
    'content_options' => __('feeds.content_options', [], 'İçerik seçenekleri'),
    'not_interested' => __('feeds.not_interested', [], 'İlgilenmiyorum'),
    'hide_topic' => __('feeds.hide_topic', [], 'Bu konuyu gizle'),
    'mute_category' => __('feeds.mute_category', [], 'Bu kategoriyi sessize al'),
    'mute_author' => __('feeds.mute_author', [], 'Yazarı sessize al'),
    'reason_recommended' => __('feeds.reason_recommended', [], 'Sizin İçin Önerilen'),
    'reason_discovery' => __('feeds.reason_discovery', [], 'Keşfet'),
    'reason_popular' => __('feeds.reason_popular', [], 'Popüler Konu'),
    'reason_explore' => __('feeds.reason_explore', [], 'Yeni İçerik'),
    'reason_relevant' => __('feeds.reason_relevant', [], 'İlgi Alanınız'),
    'reason_tooltip' => __('feeds.reason_tooltip', [], 'Bu konu :reason olduğu için gösteriliyor'),
] : [], JSON_UNESCAPED_UNICODE);
?>

<div class="discovery-page">
  <div class="discovery-page__header">
    <div class="discovery-page__title-box">
      <div class="discovery-page__badge">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
        <?= sanitize((string)__('feeds.personalized_badge', [], 'Kişiselleştirilmiş Akış')) ?>
      </div>
      <h1 class="discovery-page__title"><?= sanitize((string)__('feeds.discovery_feed_title', [], 'Keşif Akışı')) ?></h1>
      <p class="discovery-page__desc"><?= sanitize((string)__('feeds.discovery_desc', [], 'İlgi alanlarınıza ve topluluğun en çok etkileşim alan konularına göre harmanlanmış dinamik akış.')) ?></p>
    </div>

    <div class="discovery-page__actions">
      <?php if ($userId > 0): ?>
      <button type="button" id="feed-open-preferences-btn" class="feed-btn feed-btn--secondary" aria-haspopup="dialog">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        <?= sanitize((string)__('feeds.preferences_button', [], 'Akış Tercihleri')) ?>
      </button>
      <?php endif; ?>
      <button type="button" id="feed-refresh-btn" class="feed-btn feed-btn--outline" title="<?= sanitize((string)__('feeds.refresh_tooltip', [], 'Akışı Yenile')) ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
        <?= sanitize((string)__('feeds.refresh', [], 'Yenile')) ?>
      </button>
    </div>
  </div>

  <div id="discovery-feed-container" class="discovery-page__feed"
       data-next-cursor="<?= sanitize((string)$nextCursor) ?>"
       data-has-more="<?= $hasMore ? '1' : '0' ?>"
       data-session-id="<?= sanitize($sessionId) ?>"
       data-i18n="<?= sanitize((string)$feedI18nJson) ?>">
    <?php if (!empty($items)): ?>
      <?php foreach ($items as $card): ?>
        <?php \App\Core\FileLoader::include('theme.default.feed_card', ['card' => $card]); ?>
      <?php endforeach; ?>
    <?php else: ?>
      <div id="feed-empty-state">
        <?= render_status_card([
          'variant' => 'info',
          'icon' => 'fa-solid fa-compass',
          'title' => (string)__('feeds.empty_title', [], 'Henüz keşfedilecek konu bulunamadı'),
          'message' => (string)__('feeds.empty_desc', [], 'Topluluğa yeni konular eklendikçe veya ilgi alanlarınızı belirledikçe akışınız burada şekillenecektir.'),
          'actions' => [
            [
              'label' => (string)__('feeds.back_to_home', [], 'Ana Sayfaya Dön'),
              'url' => $homeUrl,
              'class' => 'btn btn--primary btn--sm',
              'icon' => 'fa-solid fa-house',
            ]
          ]
        ]) ?>
      </div>
    <?php endif; ?>
  </div>

  <div id="feed-scroll-sentinel" class="feed-sentinel" aria-hidden="true"></div>

  <div id="feed-loading-indicator" class="feed-loading" hidden>
    <div class="feed-spinner" aria-label="<?= sanitize((string)__('builder.status_loading', [], 'Yükleniyor...')) ?>"></div>
    <span><?= sanitize((string)__('feeds.loading_more', [], 'Yeni konular yükleniyor...')) ?></span>
  </div>

  <div class="discovery-page__pagination" id="feed-pagination-box" <?= !$hasMore ? 'hidden' : '' ?>>
    <button type="button" id="feed-load-more-btn" class="feed-btn feed-btn--large feed-btn--outline-primary">
      <?= sanitize((string)__('feeds.load_more', [], 'Daha Fazla Konu Yükle')) ?>
    </button>
    <noscript>
      <?php if ($hasMore && !empty($nextCursor)): ?>
        <a href="?cursor=<?= urlencode($nextCursor) ?>" class="feed-btn feed-btn--large feed-btn--primary">
          <?= sanitize((string)__('feeds.next_page', [], 'Sonraki Sayfa →')) ?>
        </a>
      <?php endif; ?>
    </noscript>
  </div>
</div>

<?php if ($userId > 0): ?>
  <?php \App\Core\FileLoader::include('theme.default.feed_preferences_modal', get_defined_vars()); ?>
<?php endif; ?>

