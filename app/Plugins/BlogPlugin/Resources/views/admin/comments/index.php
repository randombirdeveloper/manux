<?php

declare(strict_types=1);

$comments = $comments ?? [];
$currentPage = (int)($currentPage ?? 1);
$currentStatus = (string)($currentStatus ?? '');
?>
<div class="admin-content-shell">
    <div class="admin-page-header">
        <div class="admin-page-header__title">
            <h1><i class="fa-solid fa-comments text-indigo-400 mr-2"></i> <?= sanitize(__('blog.admin.comments')) ?></h1>
        </div>
    </div>

    <div class="admin-tabs-nav mb-4">
        <a href="<?= sanitize(route('admin.blog.comments')) ?>" class="admin-tab<?= ($currentStatus === '' || $currentStatus === 'all') ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.common.all')) ?>
        </a>
        <a href="<?= sanitize(route('admin.blog.comments') . '?status=pending') ?>" class="admin-tab<?= $currentStatus === 'pending' ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.author.status_review_pending')) ?>
        </a>
        <a href="<?= sanitize(route('admin.blog.comments') . '?status=approved') ?>" class="admin-tab<?= $currentStatus === 'approved' ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.author.status_approved')) ?>
        </a>
        <a href="<?= sanitize(route('admin.blog.comments') . '?status=spam') ?>" class="admin-tab<?= $currentStatus === 'spam' ? ' is-active' : '' ?>">
            <?= sanitize(__('blog.admin.spam')) ?>
        </a>
    </div>

    <div class="admin-card">
        <div class="table-responsive">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th scope="col"><?= sanitize(__('blog.common.author')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.comments.title')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.common.status')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.common.date')) ?></th>
                        <th scope="col"><?= sanitize(__('blog.author.actions')) ?></th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($comments)): ?>
                        <tr>
                            <td colspan="5" class="text-center py-6 text-muted-foreground"><?= sanitize(__('blog.common.no_records')) ?></td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($comments as $comment): ?>
                            <?php
                            $author = $comment->getGuestName() ?: 'User #' . $comment->getUserId();
                            $status = $comment->getStatus();
                            ?>
                            <tr>
                                <td>
                                    <strong><?= sanitize($author) ?></strong>
                                    <?php if ($comment->getGuestEmail()): ?>
                                        <div class="text-xs text-muted-foreground"><?= sanitize($comment->getGuestEmail()) ?></div>
                                    <?php endif; ?>
                                    <div class="text-xs font-mono text-muted-foreground/60"><?= sanitize($comment->getIpAddress() ?? '') ?></div>
                                </td>
                                <td>
                                    <div class="max-w-md text-sm whitespace-pre-wrap"><?= sanitize($comment->getContent()) ?></div>
                                </td>
                                <td>
                                    <?php if ($status->value === 'approved'): ?>
                                        <span class="badge badge--success"><?= sanitize(__('blog.author.status_approved')) ?></span>
                                    <?php elseif ($status->value === 'pending'): ?>
                                        <span class="badge badge--warning"><?= sanitize(__('blog.author.status_review_pending')) ?></span>
                                    <?php elseif ($status->value === 'spam'): ?>
                                        <span class="badge badge--danger"><?= sanitize(__('blog.admin.spam')) ?></span>
                                    <?php else: ?>
                                        <span class="badge badge--neutral"><?= sanitize($status->value) ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= date('d.m.Y H:i', strtotime($comment->getCreatedAt())) ?></td>
                                <td>
                                    <form action="<?= sanitize(route('admin.blog.comments.moderate')) ?>" method="POST" class="flex items-center gap-1">
                                        <input type="hidden" name="id" value="<?= $comment->getId() ?>" />
                                        <?php if ($status->value !== 'approved'): ?>
                                            <button type="submit" name="action" value="approve" class="btn btn--success btn--xs" title="<?= sanitize(__('blog.admin.approve')) ?>">
                                                <i class="fa-solid fa-check"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($status->value !== 'rejected'): ?>
                                            <button type="submit" name="action" value="reject" class="btn btn--warning btn--xs" title="<?= sanitize(__('blog.admin.reject')) ?>">
                                                <i class="fa-solid fa-ban"></i>
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($status->value !== 'spam'): ?>
                                            <button type="submit" name="action" value="spam" class="btn btn--secondary btn--xs" title="<?= sanitize(__('blog.admin.spam')) ?>">
                                                <i class="fa-solid fa-shield-halved"></i>
                                            </button>
                                        <?php endif; ?>
                                        <button type="submit" name="action" value="delete" class="btn btn--danger btn--xs" title="<?= sanitize(__('blog.admin.delete_permanent')) ?>" data-confirm="<?= sanitize(__('blog.admin.confirm_delete')) ?>">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
