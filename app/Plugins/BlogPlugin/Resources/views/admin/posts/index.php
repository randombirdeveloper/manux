<?php

declare(strict_types=1);

$posts = $posts ?? [];
$currentPage = (int)($currentPage ?? 1);
$totalPages = (int)($totalPages ?? 1);
$totalCount = (int)($totalCount ?? 0);
$currentStatus = (string)($currentStatus ?? '');
?>
<div class="admin-content-shell">
    <div class="admin-page-header">
        <div class="admin-page-header__title">
            <h1><i class="fa-solid fa-list text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.posts')) ?></h1>
            <span class="badge badge--neutral"><?= $totalCount ?></span>
        </div>
        <div class="admin-page-header__actions">
            <a href="<?= sanitize(route('blog.author.create')) ?>" class="btn btn--primary btn--sm" target="_blank">
                <i class="fa-solid fa-plus mr-1"></i> <?= sanitize(__('blog.nav.new_article')) ?>
            </a>
        </div>
    </div>

    <div class="admin-tabs-nav mb-4">
        <a href="<?= sanitize(route('admin.blog.posts')) ?>" class="admin-tab<?= ($currentStatus === '' || $currentStatus === 'all') ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.common.all')) ?>
        </a>
        <a href="<?= sanitize(route('admin.blog.posts') . '?status=published') ?>" class="admin-tab<?= $currentStatus === 'published' ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.author.status_published')) ?>
        </a>
        <a href="<?= sanitize(route('admin.blog.posts') . '?status=draft') ?>" class="admin-tab<?= $currentStatus === 'draft' ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.author.status_draft')) ?>
        </a>
        <a href="<?= sanitize(route('admin.blog.posts') . '?status=trashed') ?>" class="admin-tab<?= $currentStatus === 'trashed' ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.author.status_trashed')) ?>
        </a>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col"><?= sanitize(__('blog.editor.heading')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.common.author')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.admin.col_ai')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.common.status')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.common.views')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.common.date')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.author.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($posts)): ?>
                        <tr>
                            <td colspan="7" class="text-center py-6 text-muted-foreground"><?= sanitize(__('blog.common.no_records')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($posts as $post): ?>
                            <?php
                            $rev = $post->getCurrentRevision();
                            $author = $post->getAuthorData();
                            $status = $post->getStatus();
                            $isAi = $rev ? $rev->isAiGenerated() : $post->isAiGenerated();
                            ?>
                            <tr>
                                <td>
                                    <strong><?= sanitize($rev ? $rev->getTitle() : $post->getSlug()) ?></strong>
                                    <div class="text-xs text-muted-foreground"><?= sanitize(route('blog.show', ['slug' => $post->getSlug()])) ?></div>
                                </td>
                                <td><?= sanitize($author['username'] ?? __('blog.common.anonymous_author')) ?></td>
                                <td>
                                    <?php if ($isAi): ?>
                                        <span class="badge badge--warning text-xs"><i class="fa-solid fa-robot mr-1"></i> <?= sanitize(__('blog.admin.col_ai')) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-muted-foreground">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($status->value === 'published'): ?>
                                        <span class="badge badge--success"><?= sanitize(__('blog.author.status_published')) ?></span>
                                    <?php elseif ($status->value === 'trashed'): ?>
                                        <span class="badge badge--danger"><?= sanitize(__('blog.author.status_trashed')) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge--neutral"><?= sanitize(__('blog.author.status_draft')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $post->getViewCount() ?></td>
                                <td><?= date('d.m.Y', strtotime($post->getCreatedAt())) ?></td>
                                <td>
                                    <div class="flex items-center gap-2">
                                        <a href="<?= sanitize(route('blog.author.edit', ['id' => $post->getId()])) ?>" class="btn btn--secondary btn--xs" target="_blank">
                                            <i class="fa-solid fa-pen"></i>
                                        </a>
                                        <?php if ($status->value === 'published'): ?>
                                            <a href="<?= sanitize(route('blog.show', ['slug' => $post->getSlug()])) ?>" class="btn btn--secondary btn--xs" target="_blank">
                                                <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <?php if ($totalPages > 1): ?>
            <div class="p-4 border-t border-white/5 flex justify-center">
                <nav class="blog-pagination">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="<?= sanitize(route('admin.blog.posts') . '?page=' . $i . ($currentStatus !== '' ? '&status=' . urlencode($currentStatus) : '')) ?>" class="blog-pagination__link<?= $i === $currentPage ? ' is-active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </nav>
            </div>
        <?php endif; ?>
    </div>
</div>
