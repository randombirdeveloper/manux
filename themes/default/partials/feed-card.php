<?php

declare(strict_types=1);

$contentType = (string)($card['content_type'] ?? 'thread');
$contentId = (int)($card['content_id'] ?? ($card['thread_id'] ?? 0));
$contentKey = (string)($card['content_key'] ?? "{$contentType}:{$contentId}");
$threadId = (int)($card['thread_id'] ?? ($contentType === 'thread' ? $contentId : 0));
$threadSlug = (string)($card['slug'] ?? '');
$title = sanitize((string)($card['title'] ?? ''));
$url = sanitize((string)($card['url'] ?? '#'));
$excerpt = sanitize((string)($card['safe_excerpt'] ?? ''));
$coverImage = !empty($card['cover_image']) ? sanitize((string)$card['cover_image']) : '';
$readingTime = (int)($card['reading_time'] ?? 0);

$authorId = (int)($card['author']['id'] ?? 0);
$authorRawName = (string)($card['author']['name'] ?? (function_exists('__') ? __('feeds.guest') : ''));
$authorName = sanitize($authorRawName);
$authorAvatar = !empty($card['author']['avatar']) ? sanitize(\App\Core\UploadPathConfig::getAvatarUrl((string)$card['author']['avatar'])) : '/assets/images/default-avatar.png';
$authorUrl = sanitize((string)($card['author']['url'] ?? '#'));

$categoryId = (int)($card['category']['id'] ?? 0);
$categorySlug = (string)($card['category']['slug'] ?? '');
$categoryRawName = (string)($card['category']['name'] ?? ($contentType === 'blog' ? (function_exists('__') ? __('feeds.badge_blog') : '') : (function_exists('__') ? __('feeds.general_category') : '')));
$categoryName = sanitize($categoryRawName);
$categoryUrl = sanitize((string)($card['category']['url'] ?? '#'));

$replies = (int)($card['stats']['replies'] ?? 0);
$views = (int)($card['stats']['views'] ?? 0);
$likes = (int)($card['stats']['likes'] ?? 0);
$timeAgo = sanitize((string)($card['created_at_human'] ?? ''));
$reasonCode = (string)($card['reason_code'] ?? 'relevant');
$isDiscovery = !empty($card['is_discovery']);

$reasonLabels = [
    'recommended' => function_exists('__') ? (string)__('feeds.reason_recommended') : '',
    'discovery' => function_exists('__') ? (string)__('feeds.reason_discovery') : '',
    'popular' => function_exists('__') ? (string)__('feeds.reason_popular') : '',
    'explore' => function_exists('__') ? (string)__('feeds.reason_explore') : '',
    'relevant' => function_exists('__') ? (string)__('feeds.reason_relevant') : '',
];
$reasonText = $reasonLabels[$reasonCode] ?? (function_exists('__') ? (string)__('feeds.reason_recommended') : '');
$reasonTooltip = function_exists('__')
    ? (string)__('feeds.reason_tooltip', ['reason' => mb_strtolower($reasonText, 'UTF-8')])
    : '';
?>
<article class="feed-card <?= $isDiscovery ? 'feed-card--discovery' : '' ?> feed-card--<?= sanitize($contentType) ?>"
         data-content-type="<?= sanitize($contentType) ?>"
         data-content-id="<?= $contentId ?>"
         data-content-key="<?= sanitize($contentKey) ?>"
         data-thread-id="<?= $threadId ?>"
         data-category-id="<?= $categoryId ?>"
         data-author-id="<?= $authorId ?>">
  <div class="feed-card__header">
    <div class="feed-card__author-info">
      <?php if ($authorId > 0 && $authorUrl !== '' && $authorUrl !== '#'): ?>
        <a href="<?= $authorUrl ?>" class="feed-card__avatar-link" title="<?= $authorName ?>">
          <img src="<?= $authorAvatar ?>" alt="<?= $authorName ?>" class="feed-card__avatar" loading="lazy" />
        </a>
      <?php else: ?>
        <span class="feed-card__avatar-link" title="<?= $authorName ?>">
          <img src="<?= $authorAvatar ?>" alt="<?= $authorName ?>" class="feed-card__avatar" loading="lazy" />
        </span>
      <?php endif; ?>
      <div class="feed-card__meta">
        <?php if ($authorId > 0 && $authorUrl !== '' && $authorUrl !== '#'): ?>
          <a href="<?= $authorUrl ?>" class="feed-card__author-name"><?= $authorName ?></a>
        <?php else: ?>
          <span class="feed-card__author-name"><?= $authorName ?></span>
        <?php endif; ?>
        <div class="feed-card__submeta">
          <?php if ($contentType === 'blog'): ?>
            <span class="feed-card__type-badge feed-card__type-badge--blog"><?= sanitize((string)__('feeds.badge_blog')) ?></span>
            <span class="feed-card__dot">•</span>
          <?php endif; ?>
          <a href="<?= $categoryUrl ?>" class="feed-card__category-badge"><?= $categoryName ?></a>
          <span class="feed-card__dot">•</span>
          <time class="feed-card__time" datetime="<?= sanitize((string)($card['created_at'] ?? '')) ?>"><?= $timeAgo ?></time>
        </div>
      </div>
    </div>
    <div class="feed-card__header-actions">
      <span class="feed-card__reason-badge feed-card__reason-badge--<?= sanitize($reasonCode) ?>" title="<?= sanitize($reasonTooltip) ?>">
        <?= sanitize($reasonText) ?>
      </span>
      <?php if ((int)(function_exists('current_user_id') ? (current_user_id() ?? 0) : 0) > 0): ?>
      <div class="feed-card__menu-dropdown">
        <button type="button" class="feed-card__menu-btn" aria-label="<?= sanitize((string)__('feeds.content_options')) ?>" aria-expanded="false" data-menu-toggle>
          <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="1"></circle><circle cx="12" cy="5" r="1"></circle><circle cx="12" cy="19" r="1"></circle></svg>
        </button>
        <div class="feed-card__menu-popover" hidden>
          <button type="button" class="feed-card__menu-item" data-action="not_interested" data-content-type="<?= sanitize($contentType) ?>" data-content-id="<?= $contentId ?>" data-thread-id="<?= $threadId ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M18 6L6 18M6 6l12 12"/></svg>
            <?= sanitize((string)__('feeds.not_interested')) ?>
          </button>
          <button type="button" class="feed-card__menu-item" data-action="hide" data-content-type="<?= sanitize($contentType) ?>" data-content-id="<?= $contentId ?>" data-thread-id="<?= $threadId ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path><line x1="1" y1="1" x2="23" y2="23"></line></svg>
            <?= sanitize((string)__('feeds.hide_topic')) ?>
          </button>
          <?php if ($categoryId > 0): ?>
          <button type="button" class="feed-card__menu-item" data-action="mute" data-target-type="category" data-target-id="<?= $categoryId ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 5L6 9H2v6h4l5 4V5z"></path><line x1="23" y1="9" x2="17" y2="15"></line><line x1="17" y1="9" x2="23" y2="15"></line></svg>
            <?= sanitize((string)__('feeds.mute_category')) ?>
          </button>
          <?php endif; ?>
          <?php if ($authorId > 0): ?>
          <button type="button" class="feed-card__menu-item" data-action="mute" data-target-type="author" data-target-id="<?= $authorId ?>">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="18" y1="8" x2="23" y2="13"></line><line x1="23" y1="8" x2="18" y2="13"></line></svg>
            <?= sanitize((string)__('feeds.mute_author')) ?>
          </button>
          <?php endif; ?>
        </div>
      </div>
      <?php endif; ?>
    </div>
  </div>

  <?php if (!empty($coverImage)): ?>
  <div class="feed-card__cover-wrap">
    <a href="<?= $url ?>" tabindex="-1" aria-hidden="true">
      <img src="<?= $coverImage ?>" alt="<?= $title ?>" class="feed-card__cover" loading="lazy" />
    </a>
  </div>
  <?php endif; ?>

  <div class="feed-card__body">
    <h2 class="feed-card__title">
      <a href="<?= $url ?>" class="feed-card__title-link"><?= $title ?></a>
    </h2>
    <p class="feed-card__excerpt"><?= $excerpt ?></p>
  </div>

  <div class="feed-card__footer">
    <div class="feed-card__stats">
      <?php if ($contentType === 'blog'): ?>
        <?php if ($readingTime > 0): ?>
        <span class="feed-card__stat" title="<?= $readingTime ?> <?= sanitize((string)__('feeds.stat_reading_time', ['min' => $readingTime])) ?>">
          <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
          <span><?= $readingTime ?><?= sanitize((string)__('feeds.minute_short')) ?></span>
        </span>
        <?php endif; ?>
        <span class="feed-card__stat" title="<?= $replies ?> <?= sanitize((string)__('feeds.stat_comments')) ?>">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
          <span><?= $replies ?></span>
        </span>
      <?php else: ?>
        <span class="feed-card__stat" title="<?= $replies ?> <?= sanitize((string)__('feeds.stat_replies')) ?>">
          <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
          <span><?= $replies ?></span>
        </span>
      <?php endif; ?>

      <span class="feed-card__stat" title="<?= $views ?> <?= sanitize((string)__('feeds.stat_views')) ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
        <span><?= $views ?></span>
      </span>
      <?php if ($likes > 0): ?>
      <span class="feed-card__stat feed-card__stat--likes" title="<?= $likes ?> <?= sanitize((string)__('feeds.stat_likes')) ?>">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path></svg>
        <span><?= $likes ?></span>
      </span>
      <?php endif; ?>
    </div>
    <div class="feed-card__read-more">
      <a href="<?= $url ?>" class="feed-card__read-btn">
        <?= sanitize((string)__('feeds.continue_reading')) ?>
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="9 18 15 12 9 6"></polyline></svg>
      </a>
    </div>
  </div>
</article>
