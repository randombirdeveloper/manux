<?php

declare(strict_types=1);

$items = $items ?? [];
$total = (int)($total ?? 0);
$page = (int)($page ?? 1);
$totalPages = (int)($totalPages ?? 1);
$activeTab = (string)($activeTab ?? 'subscriptions');
$csrfToken = \App\Http\Middlewares\CsrfMiddleware::getToken();
?>
<div class="site-container py-6">
    <nav class="breadcrumb-nav mb-4" aria-label="<?= htmlspecialchars((string)__('theme.subscriptions.title')) ?>">
        <ol class="flex items-center gap-2 text-xs text-dark-muted">
            <li>
                <a href="<?= htmlspecialchars(route('forum.index')) ?>" class="hover:text-white transition-colors">
                    <?= htmlspecialchars((string)__('theme.header.search_placeholder') !== '' ? __('routes.home') !== 'routes.home' ? __('routes.home') : 'Home' : 'Home') ?>
                </a>
            </li>
            <li><i class="fa-solid fa-chevron-right text-[10px] text-dark-dim"></i></li>
            <li class="text-white font-medium" aria-current="page">
                <?= htmlspecialchars((string)__('theme.subscriptions.title')) ?>
            </li>
        </ol>
    </nav>

    <div class="flex items-center justify-between flex-wrap gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-white mb-1"><?= htmlspecialchars((string)__('theme.subscriptions.title')) ?></h1>
            <p class="text-sm text-dark-muted m-0"><?= htmlspecialchars((string)__('theme.subscriptions.description')) ?></p>
        </div>
    </div>

    <div class="tabs mb-5">
        <ul class="tabs-nav" role="tablist">
            <li class="tab-item">
                <a href="<?= htmlspecialchars(route('bookmarks.index')) ?>" class="tab-link" aria-selected="false">
                    <i class="fa-regular fa-bookmark text-xs"></i>
                    <span><?= htmlspecialchars((string)__('theme.bookmarks.title')) ?></span>
                </a>
            </li>
            <li class="tab-item">
                <a href="<?= htmlspecialchars(route('subscriptions.index')) ?>" class="tab-link tab-link--active" aria-selected="true">
                    <i class="fa-solid fa-bell text-xs"></i>
                    <span><?= htmlspecialchars((string)__('theme.subscriptions.title')) ?></span>
                    <span class="badge badge--primary ml-1.5" data-subscription-count><?= $total ?></span>
                </a>
            </li>
        </ul>
    </div>

    <?php if (empty($items)): ?>
        <div class="card p-12 text-center text-dark-muted bg-dark-surface border border-dark-border rounded-2xl" data-subscription-empty>
            <i class="fa-regular fa-bell-slash text-4xl mb-3 block text-dark-dim"></i>
            <h3 class="text-base font-semibold text-white mb-1"><?= htmlspecialchars((string)__('theme.subscriptions.title')) ?></h3>
            <p class="text-sm m-0 mb-4"><?= htmlspecialchars((string)__('theme.subscriptions.empty')) ?></p>
            <a href="<?= htmlspecialchars(route('threads.index')) ?>" class="btn btn--primary btn--sm inline-flex items-center gap-1.5">
                <i class="fa-solid fa-compass text-xs"></i>
                <span><?= htmlspecialchars((string)__('theme.bookmarks.browse_threads')) ?></span>
            </a>
        </div>
    <?php else: ?>
        <div class="flex flex-col gap-3" data-subscription-list>
            <?php foreach ($items as $item): ?>
                <?php
                $threadId = (int)$item['id'];
                $threadTitle = (string)$item['title'];
                $threadUrl = route('threads.show', ['id' => (string)$threadId]);
                $categoryName = (string)($item['category_name'] ?? '');
                $categorySlug = (string)($item['category_slug'] ?? '');
                $categoryId = (int)($item['category_id'] ?? 0);
                $categoryUrl = $categoryId > 0 ? route('categories.show', ['id' => (string)$categoryId]) : '#';
                $authorName = (string)($item['author_username'] ?? 'Member');
                $replyCount = max(0, (int)($item['reply_count'] ?? 0));
                $views = (int)($item['views'] ?? 0);
                $isLocked = !empty($item['is_locked']);
                $isPinned = !empty($item['is_pinned']);
                $createdAt = substr((string)($item['created_at'] ?? ''), 0, 10);
                $lastActiveAt = substr((string)($item['last_active_at'] ?? $item['created_at'] ?? ''), 0, 10);
                $lastPostAuthor = (string)($item['last_post_author'] ?? $authorName);
                ?>
                <article class="card p-4 sm:p-5 bg-dark-surface border border-dark-border hover:border-dark-hover rounded-xl transition duration-150 flex flex-col sm:flex-row sm:items-center justify-between gap-4"
                         data-subscription-card
                         data-thread-id="<?= $threadId ?>">
                    <div class="flex-1 min-w-0">
                        <div class="flex items-center gap-2 flex-wrap mb-1.5">
                            <?php if ($categoryName !== ''): ?>
                                <a href="<?= htmlspecialchars($categoryUrl) ?>" class="text-[11px] font-semibold px-2 py-0.5 rounded-full bg-brand-600/15 text-brand-400 border border-brand-600/30 hover:bg-brand-600/25 transition-colors">
                                    <?= htmlspecialchars($categoryName) ?>
                                </a>
                            <?php endif; ?>
                            <?php if ($isPinned): ?>
                                <span class="badge badge--warning text-[10px]">
                                    <i class="fa-solid fa-thumbtack mr-1"></i><?= htmlspecialchars((string)__('messages.pinned')) ?>
                                </span>
                            <?php endif; ?>
                            <?php if ($isLocked): ?>
                                <span class="badge badge--danger text-[10px]">
                                    <i class="fa-solid fa-lock mr-1"></i><?= htmlspecialchars((string)__('theme.thread.locked')) ?>
                                </span>
                            <?php endif; ?>
                            <span class="text-xs text-dark-muted">
                                <i class="fa-regular fa-clock text-[10px] mr-1"></i><?= htmlspecialchars($createdAt) ?>
                            </span>
                        </div>

                        <h2 class="text-base font-semibold text-white mb-2 leading-snug">
                            <a href="<?= htmlspecialchars($threadUrl) ?>" class="hover:text-brand-400 transition-colors">
                                <?= htmlspecialchars($threadTitle) ?>
                            </a>
                        </h2>

                        <div class="flex items-center gap-4 text-xs text-dark-muted flex-wrap">
                            <span class="flex items-center gap-1.5">
                                <i class="fa-solid fa-user text-dark-dim text-[11px]"></i>
                                <span><?= htmlspecialchars($authorName) ?></span>
                            </span>
                            <span class="flex items-center gap-1">
                                <i class="fa-regular fa-comment text-dark-dim text-[11px]"></i>
                                <span><?= $replyCount ?> <?= htmlspecialchars((string)__('messages.replies')) ?></span>
                            </span>
                            <span class="flex items-center gap-1">
                                <i class="fa-regular fa-eye text-dark-dim text-[11px]"></i>
                                <span><?= $views ?> <?= htmlspecialchars((string)__('messages.views')) ?></span>
                            </span>
                            <?php if ($replyCount > 0): ?>
                                <span class="flex items-center gap-1">
                                    <i class="fa-solid fa-reply text-dark-dim text-[11px]"></i>
                                    <span><?= htmlspecialchars($lastPostAuthor) ?> (<?= htmlspecialchars($lastActiveAt) ?>)</span>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="flex items-center gap-2 self-end sm:self-center flex-shrink-0">
                        <a href="<?= htmlspecialchars($threadUrl) ?>" class="btn btn--ghost btn--sm" title="<?= htmlspecialchars((string)__('theme.search.jump_to_post')) ?>">
                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                        </a>
                        <button type="button"
                                class="btn btn--outline btn--sm text-amber-400 hover:text-amber-300 hover:border-amber-400/40"
                                data-unfollow-thread
                                data-thread-id="<?= $threadId ?>"
                                data-confirm-text="<?= htmlspecialchars((string)__('theme.subscriptions.unfollow_confirm')) ?>"
                                data-success-text="<?= htmlspecialchars((string)__('theme.subscriptions.unfollowed_success')) ?>"
                                data-yes-text="<?= htmlspecialchars((string)__('theme.subscriptions.confirm_yes')) ?>"
                                data-cancel-text="<?= htmlspecialchars((string)__('theme.subscriptions.cancel')) ?>"
                                title="<?= htmlspecialchars((string)__('theme.subscriptions.unfollow')) ?>">
                            <i class="fa-solid fa-bell-slash mr-1.5"></i>
                            <span><?= htmlspecialchars((string)__('theme.subscriptions.unfollow')) ?></span>
                        </button>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="flex items-center justify-center gap-2 py-6" aria-label="<?= htmlspecialchars((string)__('theme.subscriptions.title')) ?>">
                <?php if ($page > 1): ?>
                    <a href="<?= htmlspecialchars(route('subscriptions.index') . '?page=' . ($page - 1)) ?>" class="btn btn--sm btn--outline">
                        <i class="fa-solid fa-chevron-left mr-1"></i><?= htmlspecialchars((string)__('messages.previous')) ?>
                    </a>
                <?php endif; ?>

                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                        <a href="<?= htmlspecialchars(route('subscriptions.index') . '?page=' . $p) ?>" class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--outline' ?>">
                            <?= $p ?>
                        </a>
                    <?php elseif (abs($p - $page) === 3): ?>
                        <span class="text-xs text-dark-muted px-1">&hellip;</span>
                    <?php endif; ?>
                <?php endfor; ?>

                <?php if ($page < $totalPages): ?>
                    <a href="<?= htmlspecialchars(route('subscriptions.index') . '?page=' . ($page + 1)) ?>" class="btn btn--sm btn--outline">
                        <?= htmlspecialchars((string)__('messages.next')) ?><i class="fa-solid fa-chevron-right ml-1"></i>
                    </a>
                <?php endif; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</div>
