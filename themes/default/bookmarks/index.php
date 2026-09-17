<?php

declare(strict_types=1);

$items = $items ?? [];
$total = (int)($total ?? 0);
$page = (int)($page ?? 1);
$totalPages = (int)($totalPages ?? 1);
$activeTab = (string)($activeTab ?? 'bookmarks');
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="profile-content-wrap">
    <div class="profile-content-header mb-6">
        <h1 class="text-2xl font-bold text-color m-0 flex items-center gap-2.5">
            <span><?= sanitize((string)__('theme.bookmarks.title')) ?></span>
            <span class="badge badge--primary text-xs" data-bookmark-count><?= $total ?></span>
        </h1>
        <p class="text-sm text-muted mt-1 mb-0"><?= sanitize((string)__('theme.bookmarks.description')) ?></p>
    </div>

    <?php if (empty($items)): ?>
        <div data-bookmark-empty>
            <?= render_status_card([
                'variant' => 'info',
                'icon' => 'fa-regular fa-bookmark',
                'title' => (string)__('theme.bookmarks.title'),
                'message' => (string)__('theme.bookmarks.empty'),
                'actions' => [
                    [
                        'label' => (string)__('theme.bookmarks.browse_threads'),
                        'url' => route('threads.index'),
                        'class' => 'btn btn--primary btn--sm',
                        'icon' => 'fa-solid fa-compass',
                    ]
                ]
            ]) ?>
        </div>
    <?php else: ?>
        <div class="flex flex-col gap-3" data-bookmark-list>
            <?php foreach ($items as $item): ?>
                <?php
                $threadId = (int)$item['id'];
                $threadTitle = (string)$item['title'];
                $threadUrl = thread_url($item);
                $categoryName = (string)($item['category_name'] ?? '');
                $categorySlug = (string)($item['category_slug'] ?? '');
                $categoryId = (int)($item['category_id'] ?? 0);
                $categoryUrl = $categoryId > 0 ? route('categories.show', ['id' => (string)$categoryId]) : '#';
                $authorName = (string)($item['author_username'] ?? __('components.forum.author'));
                $replyCount = max(0, (int)($item['reply_count'] ?? 0));
                $views = (int)($item['views'] ?? 0);
                $isLocked = !empty($item['is_locked']);
                $isPinned = !empty($item['is_pinned']);
                $createdAt = function_exists('format_localized_date') ? format_localized_date((string)($item['created_at'] ?? '')) : substr((string)($item['created_at'] ?? ''), 0, 10);
                $lastActiveAt = function_exists('format_localized_date') ? format_localized_date((string)($item['last_active_at'] ?? $item['created_at'] ?? '')) : substr((string)($item['last_active_at'] ?? $item['created_at'] ?? ''), 0, 10);
                $lastPostAuthor = (string)($item['last_post_author'] ?? $authorName);
                $bookmarkedAt = function_exists('format_localized_date') ? format_localized_date((string)($item['bookmarked_at'] ?? '')) : substr((string)($item['bookmarked_at'] ?? ''), 0, 10);
                ?>
                <article class="card p-4 sm:p-5 border rounded-xl transition duration-150 flex flex-col sm:flex-row sm:items-center justify-between gap-4 profile-item-card"
                         data-bookmark-card
                         data-thread-id="<?= $threadId ?>">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1.5">
                            <?php if ($categoryName !== ''): ?>
                                <a href="<?= sanitize($categoryUrl) ?>" class="badge badge--subtle text-[11px] font-semibold">
                                    <?= sanitize($categoryName) ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($isPinned): ?>
                                <span class="badge badge--warning text-[10px]">
                                    <i class="fa-solid fa-thumbtack mr-1"></i><?= sanitize((string)__('messages.pinned')) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($isLocked): ?>
                                <span class="badge badge--danger text-[10px]">
                                    <i class="fa-solid fa-lock mr-1"></i><?= sanitize((string)__('theme.thread.locked')) ?>
                                </span>
                            <?php endif; ?>
                            <span class="text-xs text-muted">
                                <i class="fa-regular fa-clock text-[10px] mr-1"></i><?= sanitize($createdAt) ?>
                            </span>
                        </div>

                        <h2 class="text-base font-semibold text-color mb-2 leading-snug">
                            <a href="<?= sanitize($threadUrl) ?>" class="hover:text-primary transition-colors">
                                <?= sanitize($threadTitle) ?>
                            </a>
                        </h2>

                        <div class="flex items-center gap-4 text-xs text-muted flex-wrap">
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-user text-dim text-[11px]"></i>
                                <span><?= sanitize($authorName) ?></span>
                            </span>
                            <span class="counter-badge counter-badge--replies" title="<?= sanitize((string)__('messages.replies')) ?>">
                                <i class="fa-regular fa-comment"></i>
                                <span><?= $replyCount ?></span>
                            </span>
                            <span class="counter-badge counter-badge--views" title="<?= sanitize((string)__('messages.views')) ?>">
                                <i class="fa-regular fa-eye"></i>
                                <span><?= $views ?></span>
                            </span>
                            <?php if ($replyCount > 0): ?>
                                <span class="flex items-center gap-1">
                                    <i class="fa-solid fa-reply text-dim text-[11px]"></i>
                                    <span><?= sanitize($lastPostAuthor) ?> (<?= sanitize($lastActiveAt) ?>)</span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 self-end sm:self-center flex-shrink-0">
                        <a href="<?= sanitize($threadUrl) ?>" class="btn btn--ghost btn--sm" title="<?= sanitize((string)__('theme.search.jump_to_post')) ?>">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                        <button type="button"
                                class="btn btn--outline btn--sm text-danger hover:border-danger"
                                data-remove-bookmark
                                data-thread-id="<?= $threadId ?>"
                                data-confirm-text="<?= sanitize((string)__('theme.bookmarks.remove_confirm')) ?>"
                                data-success-text="<?= sanitize((string)__('theme.bookmarks.removed_success')) ?>"
                                data-yes-text="<?= sanitize((string)__('theme.bookmarks.confirm_yes')) ?>"
                                data-cancel-text="<?= sanitize((string)__('theme.bookmarks.cancel')) ?>"
                                title="<?= sanitize((string)__('theme.bookmarks.remove')) ?>">
                            <i class="fa-solid fa-bookmark-slash mr-1.5"></i>
                            <span><?= sanitize((string)__('theme.bookmarks.remove')) ?></span>
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="flex items-center justify-center gap-2 py-6" aria-label="<?= sanitize((string)__('theme.bookmarks.title')) ?>">
                <?php if ($page > 1): ?>
                    <a href="<?= sanitize(route('bookmarks.index') . '?page=' . ($page - 1)) ?>" class="btn btn--sm btn--outline">
                        <i class="fa-solid fa-chevron-left mr-1"></i><?= sanitize((string)__('messages.previous')) ?>
                    </a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                        <a href="<?= sanitize(route('bookmarks.index') . '?page=' . $p) ?>" class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--outline' ?>">
                            <?= $p ?>
                        </a>
                    <?php elseif (abs($p - $page) === 3): ?>
                        <span class="text-xs text-muted px-1">&hellip;</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= sanitize(route('bookmarks.index') . '?page=' . ($page + 1)) ?>" class="btn btn--sm btn--outline">
                        <?= sanitize((string)__('messages.next')) ?><i class="fa-solid fa-chevron-right ml-1"></i>
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
