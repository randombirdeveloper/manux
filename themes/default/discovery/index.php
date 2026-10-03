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
$preferenceVersion = $preference_version ?? 1;
$learnFromBehavior = $learn_from_behavior ?? false;
$activeSource = (string)($source ?? 'all');
$activeSort = (string)($sort ?? 'for_you');
$tenantId = $tenant_id ?? 'default';
$feedLocale = $feed_locale ?? (function_exists('current_locale') ? current_locale() : 'tr');
$homeUrl = function_exists('route') ? route('forum.index') : '/';

$feedI18nJson = json_encode(function_exists('__') ? [
    'error_load' => __('feeds.js.error_load'),
    'confirm_reset' => __('feeds.js.confirm_reset'),
    'reset_success' => __('feeds.js.reset_success'),
    'reset_error' => __('feeds.js.reset_error'),
    'save_error' => __('feeds.js.save_error'),
    'feedback_error' => __('feeds.js.feedback_error'),
    'session_expired' => __('feeds.session_expired'),
    'guest' => __('feeds.guest'),
    'general_category' => __('feeds.general_category'),
    'continue_reading' => __('feeds.continue_reading'),
    'content_options' => __('feeds.content_options'),
    'not_interested' => __('feeds.not_interested'),
    'hide_topic' => __('feeds.hide_topic'),
    'hide_post' => __('feeds.hide_post'),
    'hide_content' => __('feeds.hide_content'),
    'mute_category' => __('feeds.mute_category'),
    'mute_author' => __('feeds.mute_author'),
    'reason_recommended' => __('feeds.reason_recommended'),
    'reason_discovery' => __('feeds.reason_discovery'),
    'reason_popular' => __('feeds.reason_popular'),
    'reason_explore' => __('feeds.reason_explore'),
    'reason_relevant' => __('feeds.reason_relevant'),
    'reason_tooltip' => __('feeds.reason_tooltip'),
    'source_all' => __('feeds.source_all'),
    'source_forum' => __('feeds.source_forum'),
    'source_blog' => __('feeds.source_blog'),
    'sort_for_you' => __('feeds.sort_for_you'),
    'sort_latest' => __('feeds.sort_latest'),
    'sort_popular' => __('feeds.sort_popular'),
    'empty_title' => __('feeds.empty_title'),
    'empty_desc' => __('feeds.empty_desc'),
    'back_to_home' => __('feeds.back_to_home'),
    'feed_end' => __('feeds.feed_end'),
    'retry' => __('feeds.retry'),
    'load_more_items' => __('feeds.load_more_items'),
    'minute_short' => __('feeds.minute_short'),
    'stat_views' => __('feeds.stat_views'),
    'stat_replies' => __('feeds.stat_replies'),
    'stat_likes' => __('feeds.stat_likes'),
    'stat_comments' => __('feeds.stat_comments'),
    'stat_reading_time' => __('feeds.stat_reading_time'),
    'cancel' => __('feeds.cancel'),
    'confirm' => __('feeds.confirm'),
] : [], JSON_UNESCAPED_UNICODE);
?>

<div class="discovery-page">
  <div class="discovery-page__header">
    <div class="discovery-page__title-box">
      <div class="discovery-page__badge">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
        <?= sanitize((string)__('feeds.personalized_badge')) ?>
      </div>
      <h1 class="discovery-page__title"><?= sanitize((string)__('feeds.discovery_feed_title')) ?></h1>
      <p class="discovery-page__desc"><?= sanitize((string)__('feeds.discovery_desc')) ?></p>
    </div>

    <div class="discovery-page__actions">
      <?php if ($userId > 0): ?>
      <button type="button" id="feed-open-preferences-btn" class="feed-btn feed-btn--secondary" aria-haspopup="dialog">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
        <?= sanitize((string)__('feeds.preferences_button')) ?>
      </button>
      <?php endif; ?>
      <button type="button" id="feed-refresh-btn" class="feed-btn feed-btn--outline" title="<?= sanitize((string)__('feeds.refresh_tooltip')) ?>">
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="23 4 23 10 17 10"></polyline><polyline points="1 20 1 14 7 14"></polyline><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"></path></svg>
        <?= sanitize((string)__('feeds.refresh')) ?>
      </button>
    </div>
  </div>

  <div class="discovery-page__controls">
    <div class="discovery-page__tabs" role="tablist" aria-label="<?= sanitize((string)__('feeds.tabs.community')) ?>">
      <button type="button" class="discovery-tab <?= $activeSource === 'all' ? 'is-active' : '' ?>" data-source="all" role="tab" aria-selected="<?= $activeSource === 'all' ? 'true' : 'false' ?>">
        <?= sanitize((string)__('feeds.source_all')) ?>
      </button>
      <button type="button" class="discovery-tab <?= $activeSource === 'forum' ? 'is-active' : '' ?>" data-source="forum" role="tab" aria-selected="<?= $activeSource === 'forum' ? 'true' : 'false' ?>">
        <?= sanitize((string)__('feeds.source_forum')) ?>
      </button>
      <button type="button" class="discovery-tab <?= $activeSource === 'blog' ? 'is-active' : '' ?>" data-source="blog" role="tab" aria-selected="<?= $activeSource === 'blog' ? 'true' : 'false' ?>">
        <?= sanitize((string)__('feeds.source_blog')) ?>
      </button>
    </div>
    <div class="discovery-page__sort-wrap">
      <button type="button" class="discovery-sort-btn <?= $activeSort === 'for_you' ? 'is-active' : '' ?>" data-sort="for_you">
        <?= sanitize((string)__('feeds.sort_for_you')) ?>
      </button>
      <button type="button" class="discovery-sort-btn <?= $activeSort === 'latest' ? 'is-active' : '' ?>" data-sort="latest">
        <?= sanitize((string)__('feeds.sort_latest')) ?>
      </button>
      <button type="button" class="discovery-sort-btn <?= $activeSort === 'popular' ? 'is-active' : '' ?>" data-sort="popular">
        <?= sanitize((string)__('feeds.sort_popular')) ?>
      </button>
    </div>
  </div>

  <div id="discovery-feed-container" class="discovery-page__feed"
       data-next-cursor="<?= sanitize((string)$nextCursor) ?>"
       data-has-more="<?= $hasMore ? '1' : '0' ?>"
       data-session-id="<?= sanitize($sessionId) ?>"
       data-source="<?= sanitize($activeSource) ?>"
       data-sort="<?= sanitize($activeSort) ?>"
       data-user-id="<?= (int)$userId ?>"
       data-preference-version="<?= (int)$preferenceVersion ?>"
       data-learn-from-behavior="<?= $learnFromBehavior ? '1' : '0' ?>"
       data-tenant-id="<?= sanitize((string)$tenantId) ?>"
       data-locale="<?= sanitize((string)$feedLocale) ?>"
       data-i18n="<?= sanitize((string)$feedI18nJson) ?>">
    <?php if (!empty($items)): ?>
      <?php foreach ($items as $card): ?>
        <?php \App\Core\FileLoader::include('theme.default.feed_card', ['card' => $card]); ?>
      <?php endforeach; ?>
    <?php else: ?>
      <?php \App\Core\FileLoader::include('theme.default.feed_empty_state'); ?>
    <?php endif; ?>
  </div>

  <template id="feed-empty-state-template">
    <?php \App\Core\FileLoader::include('theme.default.feed_empty_state'); ?>
  </template>

  <div id="feed-scroll-sentinel" class="feed-sentinel" aria-hidden="true"></div>

  <div id="feed-loading-indicator" class="feed-loading" hidden>
    <div class="feed-spinner" aria-label="<?= sanitize((string)__('builder.status_loading')) ?>"></div>
    <span><?= sanitize((string)__('feeds.loading_more')) ?></span>
  </div>

  <div class="discovery-page__pagination" id="feed-pagination-box" <?= !$hasMore && empty($items) ? 'hidden' : '' ?>>
    <button type="button" id="feed-load-more-btn" class="feed-btn feed-btn--large feed-btn--outline-primary" <?= !$hasMore ? 'hidden' : '' ?>>
      <?= sanitize((string)__('feeds.load_more')) ?>
    </button>
    <div id="feed-end-note" class="feed-end-note" <?= $hasMore || empty($items) ? 'hidden' : '' ?>>
      <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><path d="M12 8v4"></path><path d="M12 16h.01"></path></svg>
      <span><?= sanitize((string)__('feeds.feed_end')) ?></span>
    </div>
    <noscript>
      <?php if ($hasMore && !empty($nextCursor)): ?>
        <a href="?cursor=<?= urlencode((string)$nextCursor) ?>&amp;session_id=<?= urlencode((string)$sessionId) ?>&amp;source=<?= urlencode((string)$activeSource) ?>&amp;sort=<?= urlencode((string)$activeSort) ?>" class="feed-btn feed-btn--large feed-btn--primary">
          <?= sanitize((string)__('feeds.next_page')) ?>
        </a>
      <?php endif; ?>
    </noscript>
  </div>
</div>

<?php if ($userId > 0): ?>
  <?php \App\Core\FileLoader::include('theme.default.feed_preferences_modal', get_defined_vars()); ?>
<?php endif; ?>
