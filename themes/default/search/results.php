<?php

declare(strict_types=1);

$query = (string)($query ?? '');
$scope = (string)($scope ?? 'forum');
$threadId = isset($thread_id) ? (int)$thread_id : 0;
$results = (array)($results ?? []);
$total = (int)($total ?? 0);
$page = (int)($page ?? 1);
$perPage = (int)($perPage ?? 20);
$totalPages = (int)($totalPages ?? 0);
$error = (string)($error ?? '');
$warning = (string)($warning ?? '');

$searchAction = function_exists('route') ? route('search.results') : url('/search');
$entireForumUrl = $searchAction . ($query !== '' ? '?q=' . urlencode($query) . '&scope=forum' : '');
?>
<div class="site-container py-8 max-w-[1280px] mx-auto w-full px-4 sm:px-6 lg:px-8">
    <div class="search-page flex flex-col gap-6 w-full">
        <div class="search-page__header card p-6 w-full bg-surface border border-white/10 rounded-2xl">
            <h1 class="text-2xl lg:text-[28px] font-bold text-white tracking-tight leading-snug mb-4">
                <?= htmlspecialchars((string)__('search_engine.title')) ?>
            </h1>

            <form action="<?= htmlspecialchars($searchAction) ?>" method="GET" class="search-form flex flex-col sm:flex-row gap-3 w-full" role="search">
                <div class="relative flex-1">
                    <i class="fa-solid fa-magnifying-glass absolute left-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-sm pointer-events-none" aria-hidden="true"></i>
                    <input type="search"
                           name="q"
                           id="search-page-input"
                           value="<?= htmlspecialchars($query) ?>"
                           placeholder="<?= htmlspecialchars((string)($scope === 'thread' ? __('search_engine.search_thread_placeholder') : __('search_engine.search_forum_placeholder'))) ?>"
                           class="form-control pl-10 pr-10 h-11 w-full rounded-xl bg-surface-elevated border border-white/10 text-white placeholder:text-muted focus:border-primary text-sm"
                           autocomplete="off"
                           required />
                    <?php if ($query !== ''): ?>
                        <a href="<?= htmlspecialchars($searchAction . ($scope === 'thread' && $threadId > 0 ? '?scope=thread&thread_id=' . $threadId : '')) ?>"
                           class="absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted hover:text-white text-xs"
                           title="<?= htmlspecialchars((string)__('search_engine.clear_search')) ?>"
                           aria-label="<?= htmlspecialchars((string)__('search_engine.clear_search')) ?>">
                            <i class="fa-solid fa-xmark"></i>
                        </a>
                    <?php endif; ?>
                </div>

                <?php if ($scope === 'thread' && $threadId > 0): ?>
                    <input type="hidden" name="scope" value="thread" />
                    <input type="hidden" name="thread_id" value="<?= $threadId ?>" />
                <?php else: ?>
                    <input type="hidden" name="scope" value="forum" />
                <?php endif; ?>

                <button type="submit" class="btn btn--primary h-11 px-6 rounded-xl inline-flex items-center justify-center gap-2 font-semibold">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    <span><?= htmlspecialchars((string)__('search_engine.search_button')) ?></span>
                </button>
            </form>

            <div class="search-meta flex items-center justify-between flex-wrap gap-2 mt-4 pt-4 border-t border-white/5 text-xs text-dark-muted">
                <div class="flex items-center gap-2">
                    <span class="badge badge--neutral text-[11px]">
                        <?= htmlspecialchars((string)($scope === 'thread' ? __('search_engine.scope_thread') : __('search_engine.scope_forum'))) ?>
                    </span>
                    <?php if ($query !== ''): ?>
                        <span>
                            <?= htmlspecialchars((string)__('search_engine.results_count', ['count' => (string)$total, 'query' => $query])) ?>
                        </span>
                    <?php endif; ?>
                </div>

                <?php if ($scope === 'thread' && $threadId > 0): ?>
                    <div>
                        <a href="<?= htmlspecialchars($entireForumUrl) ?>" class="text-primary hover:underline inline-flex items-center gap-1.5 font-medium">
                            <i class="fa-solid fa-globe text-[11px]"></i>
                            <span><?= htmlspecialchars((string)__('search_engine.search_entire_forum')) ?></span>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="search-page__body flex flex-col gap-4 w-full">
            <?php if ($warning !== ''): ?>
                <div class="card p-4 bg-amber-500/10 border border-amber-500/20 rounded-xl flex items-center gap-3 text-amber-200 text-sm">
                    <i class="fa-solid fa-circle-info text-base text-amber-400 shrink-0"></i>
                    <span><?= htmlspecialchars((string)__('search_engine.scope_changed_warning')) ?></span>
                </div>
            <?php endif; ?>
            <?php if ($error === 'thread_not_accessible'): ?>
                <div class="card p-8 text-center bg-surface border border-rose-500/20 rounded-2xl">
                    <i class="fa-solid fa-lock text-3xl mb-3 text-rose-400 block" aria-hidden="true"></i>
                    <h3 class="text-base font-semibold text-white mb-2"><?= htmlspecialchars((string)__('search_engine.thread_not_accessible')) ?></h3>
                    <p class="text-sm text-muted max-w-md mx-auto mb-4"><?= htmlspecialchars((string)__('search_engine.scope_changed_warning')) ?></p>
                    <a href="<?= htmlspecialchars($entireForumUrl) ?>" class="btn btn--primary btn--sm inline-flex items-center gap-1.5">
                        <i class="fa-solid fa-globe text-xs"></i>
                        <span><?= htmlspecialchars((string)__('search_engine.search_entire_forum')) ?></span>
                    </a>
                </div>
            <?php elseif ($error === 'search_failed'): ?>
                <div class="card p-8 text-center bg-surface border border-rose-500/20 rounded-2xl">
                    <i class="fa-solid fa-triangle-exclamation text-3xl mb-3 text-rose-400 block" aria-hidden="true"></i>
                    <h3 class="text-base font-semibold text-white mb-2"><?= htmlspecialchars((string)__('search_engine.search_failed')) ?></h3>
                    <p class="text-sm text-muted max-w-md mx-auto"><?= htmlspecialchars((string)__('search_engine.no_results_desc')) ?></p>
                </div>
            <?php elseif ($query === ''): ?>
                <div class="card p-8 text-center bg-surface border border-white/10 rounded-2xl text-muted">
                    <i class="fa-solid fa-magnifying-glass text-3xl mb-3 text-dark-muted block"></i>
                    <p class="m-0 text-sm"><?= htmlspecialchars((string)__('search_engine.empty_query_warning')) ?></p>
                </div>
            <?php elseif (empty($results)): ?>
                <div class="card p-8 text-center bg-surface border border-white/10 rounded-2xl">
                    <i class="fa-regular fa-folder-open text-3xl mb-3 text-dark-muted block"></i>
                    <h3 class="text-base font-semibold text-white mb-2"><?= htmlspecialchars((string)__('search_engine.no_results_title')) ?></h3>
                    <p class="text-sm text-muted max-w-md mx-auto mb-4"><?= htmlspecialchars((string)__('search_engine.no_results_desc')) ?></p>
                    <?php if ($scope === 'thread' && $threadId > 0): ?>
                        <a href="<?= htmlspecialchars($entireForumUrl) ?>" class="btn btn--outline btn--sm">
                            <i class="fa-solid fa-globe mr-1.5"></i>
                            <span><?= htmlspecialchars((string)__('search_engine.search_entire_forum')) ?></span>
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="search-results-list flex flex-col gap-3 w-full">
                    <?php foreach ($results as $item): ?>
                        <?php
                        $itemTitle = \App\Services\TextPresenter::normalizeTitle((string)($item['title'] ?? ''));
                        $itemSnippet = (string)($item['snippet'] ?? '');
                        $itemAuthor = \App\Services\TextPresenter::safeText((string)($item['author_name'] ?? ''));
                        $itemCreatedAt = (string)($item['created_at'] ?? '');
                        $itemDate = substr($itemCreatedAt, 0, 10);
                        $itemUrl = (string)($item['target_url'] ?? '#');
                        $itemCategory = \App\Services\TextPresenter::safeText((string)($item['category_name'] ?? ''));
                        $itemType = (string)($item['type'] ?? 'thread');
                        $itemPostNumber = isset($item['post_number']) ? (int)$item['post_number'] : 0;
                        ?>
                        <article class="search-result-card card p-5 bg-surface border border-white/10 hover:border-white/20 rounded-xl transition duration-150 flex flex-col gap-2">
                            <div class="flex items-center justify-between gap-3 flex-wrap">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <?php if ($itemType === 'post'): ?>
                                        <span class="badge badge--neutral text-[10px] uppercase font-semibold">
                                            <i class="fa-regular fa-comment mr-1"></i><?= htmlspecialchars((string)__('admin.analytics.posts')) ?>
                                        </span>
                                    <?php else: ?>
                                        <span class="badge badge--primary text-[10px] uppercase font-semibold">
                                            <i class="fa-solid fa-layer-group mr-1"></i><?= htmlspecialchars((string)__('admin.nav.topics')) ?>
                                        </span>
                                    <?php endif; ?>
                                    <h2 class="text-base font-bold text-white m-0 tracking-tight">
                                        <a href="<?= htmlspecialchars($itemUrl) ?>" class="hover:text-primary transition-colors">
                                            <?= $itemTitle ?>
                                        </a>
                                    </h2>
                                </div>
                                <?php if ($itemCategory !== ''): ?>
                                    <span class="badge badge--ghost text-[11px] font-medium inline-flex items-center gap-1">
                                        <i class="fa-solid fa-folder text-warning text-[10px]" aria-hidden="true"></i>
                                        <span><?= $itemCategory ?></span>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <?php if ($itemSnippet !== ''): ?>
                                <p class="search-result-snippet text-sm text-muted leading-relaxed m-0 line-clamp-3">
                                    <?= htmlspecialchars($itemSnippet) ?>
                                </p>
                            <?php endif; ?>

                            <div class="search-result-footer flex items-center justify-between gap-3 pt-2 border-t border-white/5 text-xs text-dark-muted flex-wrap">
                                <div class="flex items-center gap-3">
                                    <span class="inline-flex items-center gap-1 text-white font-medium">
                                        <i class="fa-regular fa-user text-primary" aria-hidden="true"></i>
                                        <span><?= $itemAuthor ?></span>
                                    </span>
                                    <span>&bull;</span>
                                    <time datetime="<?= htmlspecialchars($itemCreatedAt) ?>" class="inline-flex items-center gap-1">
                                        <i class="fa-regular fa-calendar text-primary" aria-hidden="true"></i>
                                        <span><?= htmlspecialchars($itemDate) ?></span>
                                    </time>
                                    <?php if ($itemType === 'post' && $itemPostNumber > 0): ?>
                                        <span>&bull;</span>
                                        <span class="text-primary font-medium">
                                            <?= htmlspecialchars((string)__('search_engine.in_post', ['number' => (string)$itemPostNumber])) ?>
                                        </span>
                                    <?php endif; ?>
                                </div>

                                <div>
                                    <a href="<?= htmlspecialchars($itemUrl) ?>" class="text-xs text-primary hover:underline font-semibold inline-flex items-center gap-1">
                                        <span><?= htmlspecialchars((string)__('search_engine.jump_to_post')) ?></span>
                                        <i class="fa-solid fa-arrow-right text-[10px]"></i>
                                    </a>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <?php if ($totalPages > 1): ?>
                    <?php
                    $basePaginationUrl = $searchAction . '?q=' . urlencode($query) . '&scope=' . urlencode($scope);
                    if ($scope === 'thread' && $threadId > 0) {
                        $basePaginationUrl .= '&thread_id=' . $threadId;
                    }
                    ?>
                    <nav class="flex items-center justify-center gap-2 py-6" aria-label="<?= htmlspecialchars((string)__('admin.nav.topics')) ?>">
                        <?php if ($page > 1): ?>
                            <a href="<?= htmlspecialchars($basePaginationUrl . '&page=' . ($page - 1)) ?>" class="btn btn--sm btn--outline">
                                <i class="fa-solid fa-chevron-left mr-1"></i><?= htmlspecialchars((string)__('messages.previous')) ?>
                            </a>
                        <?php endif; ?>

                        <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                            <?php if ($p === 1 || $p === $totalPages || abs($p - $page) <= 2): ?>
                                <a href="<?= htmlspecialchars($basePaginationUrl . '&page=' . $p) ?>" class="btn btn--sm <?= $p === $page ? 'btn--primary' : 'btn--outline' ?>">
                                    <?= $p ?>
                                </a>
                            <?php elseif (abs($p - $page) === 3): ?>
                                <span class="text-xs text-dark-muted px-1">&hellip;</span>
                            <?php endif; ?>
                        <?php endfor; ?>

                        <?php if ($page < $totalPages): ?>
                            <a href="<?= htmlspecialchars($basePaginationUrl . '&page=' . ($page + 1)) ?>" class="btn btn--sm btn--outline">
                                <?= htmlspecialchars((string)__('messages.next')) ?><i class="fa-solid fa-chevron-right ml-1"></i>
                            </a>
                        <?php endif; ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div>

        <?php if (isset($forumStats) && is_array($forumStats)): ?>
            <div class="mt-4">
                <?php \App\View\ViewRenderer::include(dirname(__DIR__) . '/partials/forum-statistics.php', array_merge(get_defined_vars(), ['stats' => $forumStats])); ?>
            </div>
        <?php endif; ?>
    </div>
</div>
