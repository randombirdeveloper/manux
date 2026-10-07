<?php

declare(strict_types=1);

if (!array_key_exists('items', get_defined_vars())) {
    $items = [];
    if (function_exists('app') && app()->has(\App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService::class)) {
        try {
            $feedService = app(\App\Modules\Discovery\Application\Service\DiscoveryFeedQueryService::class);
            $userId = (int)($GLOBALS['_SESSION']['user_id'] ?? 0);
            $roleId = (int)($GLOBALS['_SESSION']['role_id'] ?? 5);
            $res = $feedService->getFeed('default', $userId, $roleId, null, 10);
            $items = $res['items'] ?? [];
        } catch (\Throwable) {
            $items = [];
        }
    }
}
$discoverUrl = route('discovery.index');
?>
<section class="feed-widget" aria-labelledby="feed-widget-heading">
  <div class="feed-widget__header">
    <div class="feed-widget__title-group">
      <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="feed-widget__icon"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
      <h2 id="feed-widget-heading" class="feed-widget__title"><?= sanitize((string)__('feeds.discovery_feed_title')) ?></h2>
    </div>
    <a href="<?= sanitize($discoverUrl) ?>" class="feed-widget__all-link">
      <?= sanitize((string)__('feeds.view_all')) ?>
      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
    </a>
  </div>

  <div class="feed-widget__list">
    <?php if (!empty($items)): ?>
      <?php foreach ($items as $card): ?>
        <?php \App\Core\FileLoader::include('theme.default.feed_card', ['card' => $card]); ?>
      <?php endforeach; ?>
    <?php else: ?>
      <?= render_status_card([
        'variant' => 'info',
        'icon' => 'fa-solid fa-compass',
        'title' => (string)__('feeds.empty_title'),
        'message' => (string)__('feeds.empty_desc'),
        'compact' => true,
      ]) ?>
    <?php endif; ?>
  </div>

  <div class="feed-widget__footer">
    <a href="<?= sanitize($discoverUrl) ?>" class="feed-btn feed-btn--outline-primary feed-widget__more-btn">
      <?= sanitize((string)__('feeds.explore_more')) ?>
    </a>
  </div>
</section>
