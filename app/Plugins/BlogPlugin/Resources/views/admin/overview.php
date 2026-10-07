<?php

declare(strict_types=1);

$totalPosts = (int)($totalPosts ?? 0);
$publishedCount = (int)($publishedCount ?? 0);
$draftCount = (int)($draftCount ?? 0);
$pendingCount = (int)($pendingCount ?? 0);
$pendingReviews = $pendingReviews ?? [];
$totalViews = (int)($totalViews ?? 0);
$categoriesCount = (int)($categoriesCount ?? 0);
$tagsCount = (int)($tagsCount ?? 0);
$popularPosts = $popularPosts ?? [];
?>
<div class="admin-content-shell">
    <div class="admin-page-header">
        <div class="admin-page-header__title">
            <h1><i class="fa-solid fa-newspaper text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.overview')) ?></h1>
        </div>
        <div class="admin-page-header__actions">
            <a href="<?= sanitize(route('admin.blog.posts')) ?>" class="btn btn--secondary btn--sm">
                <i class="fa-solid fa-list mr-1"></i> <?= sanitize(__('blog.admin.posts')) ?>
            </a>
            <a href="<?= sanitize(route('admin.blog.settings')) ?>" class="btn btn--primary btn--sm">
                <i class="fa-solid fa-sliders mr-1"></i> <?= sanitize(__('blog.admin.settings')) ?>
            </a>
        </div>
    </div>

    <div class="admin-stats-grid mb-6">
        <div class="stat-card">
            <div class="stat-card__icon bg-indigo-500/10 text-indigo-400">
                <i class="fa-solid fa-file-lines"></i>
            </div>
            <div class="stat-card__info">
                <div class="stat-card__value"><?= $totalPosts ?></div>
                <div class="stat-card__label"><?= sanitize(__('blog.admin.total_posts')) ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__icon bg-emerald-500/10 text-emerald-400">
                <i class="fa-solid fa-circle-check"></i>
            </div>
            <div class="stat-card__info">
                <div class="stat-card__value"><?= $publishedCount ?></div>
                <div class="stat-card__label"><?= sanitize(__('blog.author.status_published')) ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__icon bg-amber-500/10 text-amber-400">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <div class="stat-card__info">
                <div class="stat-card__value"><?= $pendingCount ?></div>
                <div class="stat-card__label"><?= sanitize(__('blog.admin.pending_reviews')) ?></div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-card__icon bg-cyan-500/10 text-cyan-400">
                <i class="fa-solid fa-eye"></i>
            </div>
            <div class="stat-card__info">
                <div class="stat-card__value"><?= $totalViews ?></div>
                <div class="stat-card__label"><?= sanitize(__('blog.admin.total_views')) ?></div>
            </div>
        </div>
    </div>

    <?php if (!empty($pendingReviews)): ?>
        <div class="admin-card mb-6">
            <div class="admin-card__header flex items-center justify-between">
                <h2 class="admin-card__title text-amber-400"><i class="fa-solid fa-triangle-exclamation mr-2"></i> <?= sanitize(__('blog.admin.pending_reviews')) ?> (<?= count($pendingReviews) ?>)</h2>
            </div>
            <div class="table-responsive">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col"><?= sanitize(__('blog.editor.heading')) ?></th>
                            <th scope="col"><?= sanitize(__('blog.author.revision')) ?></th>
                            <th scope="col"><?= sanitize(__('blog.common.date')) ?></th>
                            <th scope="col"><?= sanitize(__('blog.author.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($pendingReviews as $rev): ?>
                            <tr>
                                <td>
                                    <strong><?= sanitize($rev->getTitle()) ?></strong>
                                    <div class="text-xs text-muted-foreground mt-0.5"><?= sanitize($rev->getExcerpt() ?? '') ?></div>
                                </td>
                                <td><span class="badge badge--neutral"><?= 'r' . $rev->getRevisionNumber() . ' (v' . $rev->getVersion() . ')' ?></span></td>
                                <td><?= date('d.m.Y H:i', strtotime($rev->getUpdatedAt())) ?></td>
                                <td>
                                    <a href="<?= sanitize(route('admin.blog.review', ['post_id' => $rev->getPostId(), 'rev_id' => $rev->getId()])) ?>" class="btn btn--primary btn--xs">
                                        <i class="fa-solid fa-magnifying-glass mr-1"></i> <?= sanitize(__('blog.admin.review_article')) ?>
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <div class="admin-grid-2col">
        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><i class="fa-solid fa-fire text-amber-500 mr-2"></i> <?= sanitize(__('blog.slider.popular_badge')) ?></h2>
            </div>
            <?php if (empty($popularPosts)): ?>
                <p class="p-4 text-muted-foreground"><?= sanitize(__('blog.common.no_records')) ?></p>
            <?php else: ?>
                <ul class="admin-list">
                    <?php foreach ($popularPosts as $pop): ?>
                        <?php $rev = $pop->getLiveRevision() ?? $pop->getCurrentRevision();
                        if (!$rev) {
                            continue;
                        } ?>
                        <li class="admin-list__item flex items-center justify-between py-2 border-b border-white/5">
                            <span class="font-medium"><?= sanitize($rev->getTitle()) ?></span>
                            <span class="badge badge--primary"><?= $pop->getViewCount() ?> <?= sanitize(__('blog.common.views')) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="admin-card">
            <div class="admin-card__header">
                <h2 class="admin-card__title"><i class="fa-solid fa-layer-group text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.categories')) ?> & <?= sanitize(__('blog.admin.tags')) ?></h2>
            </div>
            <div class="p-4 flex gap-4">
                <a href="<?= sanitize(route('admin.blog.categories')) ?>" class="admin-shortcut-box flex-1 p-4 rounded-xl border border-white/10 bg-white/5 hover:border-indigo-500/50 block text-center">
                    <div class="text-2xl font-bold text-indigo-400 mb-1"><?= $categoriesCount ?></div>
                    <div class="text-xs text-muted-foreground"><?= sanitize(__('blog.admin.categories')) ?></div>
                </a>
                <a href="<?= sanitize(route('admin.blog.tags')) ?>" class="admin-shortcut-box flex-1 p-4 rounded-xl border border-white/10 bg-white/5 hover:border-indigo-500/50 block text-center">
                    <div class="text-2xl font-bold text-cyan-400 mb-1"><?= $tagsCount ?></div>
                    <div class="text-xs text-muted-foreground"><?= sanitize(__('blog.admin.tags')) ?></div>
                </a>
            </div>
        </div>
    </div>
</div>
