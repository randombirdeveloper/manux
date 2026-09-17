<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('blog_css')->enqueue('sweetalert2')->enqueue('sweetalert2_js');

$posts = $posts ?? [];
$currentPage = (int)($currentPage ?? 1);
$totalPages = (int)($totalPages ?? 1);
$totalCount = (int)($totalCount ?? 0);
$user = $user ?? null;
?>
<div class="blog-page">
    <div class="blog-container">
        <div class="blog-dashboard-header">
            <div class="blog-dashboard-header__left">
                <h1 class="blog-dashboard-header__title"><i class="fa-solid fa-newspaper"></i> <?= sanitize(__('blog.author.my_articles')) ?></h1>
                <p class="blog-dashboard-header__sub"><?= sanitize(__('blog.common.pagination_summary', ['count' => $totalCount])) ?></p>
            </div>
            <div class="blog-dashboard-header__right">
                <a href="<?= sanitize(route('blog.author.create')) ?>" class="blog-btn blog-btn--primary">
                    <i class="fa-solid fa-pen-nib"></i> <?= sanitize(__('blog.nav.new_article')) ?>
                </a>
            </div>
        </div>

        <?php if (empty($posts)): ?>
            <?= render_status_card([
                'variant' => 'neutral',
                'icon' => 'fa-solid fa-newspaper',
                'title' => __('blog.author.no_posts_yet'),
                'actions' => [
                    [
                        'label' => __('blog.author.write_first'),
                        'url' => route('blog.author.create'),
                        'class' => 'btn btn--primary',
                        'icon' => 'fa-solid fa-plus',
                    ],
                ],
            ]) ?>
        <?php else: ?>
            <div class="blog-author-table-wrap">
                <table class="blog-author-table">
                    <thead>
                        <tr>
                            <th><?= sanitize(__('blog.editor.heading')) ?></th>
                            <th><?= sanitize(__('blog.admin.categories')) ?></th>
                            <th><?= sanitize(__('blog.author.col_ai')) ?></th>
                            <th><?= sanitize(__('blog.author.revision')) ?></th>
                            <th><?= sanitize(__('blog.common.status')) ?></th>
                            <th><?= sanitize(__('blog.common.views')) ?></th>
                            <th><?= sanitize(__('blog.author.actions')) ?></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($posts as $post): ?>
                            <?php
                            $rev = $post->getCurrentRevision();
                            $status = $post->getStatus();
                            $revStatus = $rev ? $rev->getStatus() : null;
                            $editUrl = route('blog.author.edit', ['id' => $post->getId()]);
                            $previewUrl = route('blog.show', ['slug' => $post->getSlug()]);
                            $submitUrl = route('blog.author.submit', ['id' => $post->getId()]);
                            ?>
                            <tr class="blog-author-row">
                                <td class="blog-author-col-title">
                                    <a href="<?= sanitize($editUrl) ?>" class="blog-author-post-title"><?= sanitize($rev ? $rev->getTitle() : $post->getSlug()) ?></a>
                                    <div class="blog-author-post-meta">
                                        <span><i class="fa-regular fa-calendar"></i> <?= date('d.m.Y H:i', strtotime($post->getUpdatedAt())) ?></span>
                                        <span><i class="fa-regular fa-clock"></i> <?= $post->getReadingTime() ?> <?= sanitize(__('blog.common.min_read')) ?></span>
                                    </div>
                                    <?php if ($rev && $rev->getFeedbackNote() && $revStatus && $revStatus->value === 'rejected'): ?>
                                        <div class="blog-author-feedback-box">
                                            <i class="fa-solid fa-triangle-exclamation"></i>
                                            <strong><?= sanitize(__('blog.author.feedback_from_editor')) ?>:</strong> <?= sanitize($rev->getFeedbackNote()) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php foreach ($post->getCategories() as $cat): ?>
                                        <span class="blog-badge blog-badge--sm" style="background-color: <?= sanitize($cat->getColor()) ?>20; color: <?= sanitize($cat->getColor()) ?>;">
                                            <?= sanitize($cat->getName()) ?>
                                        </span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php if ($rev ? $rev->isAiGenerated() : $post->isAiGenerated()): ?>
                                        <span class="blog-badge blog-badge--sm" style="background-color: rgba(234, 179, 8, 0.15); color: rgb(234, 179, 8);"><i class="fa-solid fa-robot"></i> <?= sanitize(__('blog.ai_generated')) ?></span>
                                    <?php else: ?>
                                        <span class="text-xs text-muted-foreground">-</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="blog-revision-badge"><?= 'v' . ($rev ? $rev->getVersion() : 1) . ' (r' . ($rev ? $rev->getRevisionNumber() : 1) . ')' ?></span>
                                </td>
                                <td>
                                    <?php if ($status->value === 'published'): ?>
                                        <span class="blog-status-badge blog-status-badge--published"><?= sanitize(__('blog.author.status_published')) ?></span>
                                    <?php elseif ($revStatus && $revStatus->value === 'review_pending'): ?>
                                        <span class="blog-status-badge blog-status-badge--pending"><?= sanitize(__('blog.author.status_review_pending')) ?></span>
                                    <?php elseif ($revStatus && $revStatus->value === 'rejected'): ?>
                                        <span class="blog-status-badge blog-status-badge--rejected"><?= sanitize(__('blog.author.status_rejected')) ?></span>
                                    <?php else: ?>
                                        <span class="blog-status-badge blog-status-badge--draft"><?= sanitize(__('blog.author.status_draft')) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= $post->getViewCount() ?></td>
                                <td class="blog-author-col-actions">
                                    <a href="<?= sanitize($editUrl) ?>" class="blog-btn-icon" title="<?= sanitize(__('blog.author.edit')) ?>">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <?php if ($status->value === 'published'): ?>
                                        <a href="<?= sanitize($previewUrl) ?>" class="blog-btn-icon" title="<?= sanitize(__('blog.author.preview')) ?>" target="_blank">
                                            <i class="fa-solid fa-arrow-up-right-from-square"></i>
                                        </a>
                                    <?php endif; ?>
                                    <?php if ($revStatus && ($revStatus->value === 'draft' || $revStatus->value === 'rejected')): ?>
                                        <form action="<?= sanitize($submitUrl) ?>" method="POST" style="display:inline;">
                                            <button type="submit" class="blog-btn-icon blog-btn-icon--submit" title="<?= sanitize(__('blog.author.submit_for_review')) ?>" data-confirm="<?= sanitize(__('blog.author.submit_for_review')) ?>?">
                                                <i class="fa-solid fa-paper-plane"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <?php if ($totalPages > 1): ?>
                <nav class="blog-pagination" aria-label="<?= sanitize(__('blog.common.pagination')) ?>">
                    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                        <a href="<?= sanitize(route('blog.author.my_posts') . '?page=' . $i) ?>" class="blog-pagination__link<?= $i === $currentPage ? ' is-active' : '' ?>">
                            <?= $i ?>
                        </a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
