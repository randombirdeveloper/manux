<?php

declare(strict_types=1);

$results = (array)($results ?? []);
$viewMode = (string)($viewMode ?? ($view ?? 'compact'));
$query = (string)($query ?? '');
$highlightMatch = isset($highlightMatch) && is_callable($highlightMatch) ? $highlightMatch : static function (string $text, string $searchQuery): string {
    $escapedText = sanitize($text);
    $cleanQuery = trim($searchQuery);
    if ($cleanQuery === '') {
        return $escapedText;
    }
    $escapedQuery = preg_quote($cleanQuery, '/');
    return (string)preg_replace('/(' . $escapedQuery . ')/iu', '<mark>$1</mark>', $escapedText);
};
?>
<div class="search-results-list search-results-list--<?= $viewMode === 'card' ? 'card' : 'compact' ?>">
    <?php foreach ($results as $item): ?>
        <?php
        $itemTitle = \App\Services\TextPresenter::normalizeTitle((string)($item['title'] ?? ''));
        $itemSnippet = (string)($item['snippet'] ?? '');
        $itemAuthor = \App\Services\TextPresenter::safeText((string)($item['author_name'] ?? ''));
        $itemCreatedAt = (string)($item['created_at'] ?? '');
        $itemDate = function_exists('format_localized_date') ? format_localized_date($itemCreatedAt) : substr($itemCreatedAt, 0, 10);
        $itemUrl = (string)($item['target_url'] ?? '#');
        $itemCategory = \App\Services\TextPresenter::safeText((string)($item['category_name'] ?? ''));
        $itemType = (string)($item['type'] ?? 'thread');
        $matchingPostId = isset($item['matching_post_id']) && is_numeric($item['matching_post_id']) ? (int)$item['matching_post_id'] : null;
        $itemPostNumber = isset($item['post_number']) && is_numeric($item['post_number']) ? (int)$item['post_number'] : 0;
        ?>
        <article class="search-result-card">
            <div class="search-result-card__header">
                <div class="search-result-card__title-row">
                    <?php if ($itemType === 'post' || $matchingPostId !== null): ?>
                        <span class="badge badge--neutral">
                            <i class="fa-regular fa-comment mr-1" aria-hidden="true"></i><?= sanitize((string)__('admin.analytics.posts')) ?>
                        </span>
                    <?php else: ?>
                        <span class="badge badge--primary">
                            <i class="fa-solid fa-layer-group mr-1" aria-hidden="true"></i><?= sanitize((string)__('admin.nav.topics')) ?>
                        </span>
                    <?php endif; ?>
                    <h2 class="search-result-card__title">
                        <a href="<?= sanitize($itemUrl) ?>">
                            <?= $itemTitle ?>
                        </a>
                    </h2>
                </div>
                <?php if ($itemCategory !== ''): ?>
                    <span class="badge badge--ghost">
                        <i class="fa-solid fa-folder mr-1" aria-hidden="true"></i>
                        <span><?= $itemCategory ?></span>
                    </span>
                <?php endif; ?>
            </div>

            <?php if ($itemSnippet !== ''): ?>
                <p class="search-result-card__snippet">
                    <?= $highlightMatch($itemSnippet, $query) ?>
                </p>
            <?php endif; ?>

            <div class="search-result-card__footer">
                <div class="search-result-card__meta">
                    <span class="search-result-card__author">
                        <i class="fa-regular fa-user" aria-hidden="true"></i>
                        <span><?= $itemAuthor ?></span>
                    </span>
                    <time datetime="<?= sanitize($itemCreatedAt) ?>" class="inline-flex items-center gap-1">
                        <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                        <span><?= sanitize($itemDate) ?></span>
                    </time>
                    <?php if ($itemType === 'post' && $itemPostNumber > 0): ?>
                        <span class="text-primary font-medium">
                            <?= sanitize((string)__('search_engine.in_post', ['number' => (string)$itemPostNumber])) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <div>
                    <a href="<?= sanitize($itemUrl) ?>" class="search-result-card__action-btn">
                        <?php if ($itemType === 'post' || $matchingPostId !== null): ?>
                            <span><?= sanitize((string)__('search_engine.jump_to_post')) ?></span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        <?php elseif ($itemType === 'blog'): ?>
                            <span><?= sanitize((string)__('blog.read_more')) ?></span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        <?php else: ?>
                            <span><?= sanitize((string)__('search_engine.view_thread')) ?></span>
                            <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </article>
    <?php endforeach; ?>
</div>
