<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()->enqueue('blog_css')->enqueue('sweetalert2')->enqueue('sweetalert2_js')->enqueue('blog_comments_js');

$post = $post ?? null;
$revision = $revision ?? null;
if ($post === null || $revision === null) {
    return;
}

$author = $post->getAuthorData();
$categories = $post->getCategories();
$tags = $post->getTags();
$comments = $comments ?? [];
$popularPosts = $popularPosts ?? [];
$schemaJson = $schemaJson ?? '{}';
$currentUser = $currentUser ?? null;
$isModerator = (bool)($isModerator ?? false);
$guestCommentsEnabled = (bool)($guestCommentsEnabled ?? true);
$formatter = new \App\View\Editor\MarkdownEditorFormatter();
$renderedContent = $renderedContent ?? $formatter->renderBlog($revision->getContent());
$siteUrl = function_exists('site_url') ? site_url('') : '';
$currentUrl = $postUrl ?? (function_exists('route') ? route('blog.show', ['slug' => $post->getSlug()]) : '/blog/yazi/' . $post->getSlug());
if ($siteUrl !== '' && !str_starts_with($currentUrl, 'http://') && !str_starts_with($currentUrl, 'https://')) {
    $currentUrl = rtrim($siteUrl, '/') . '/' . ltrim($currentUrl, '/');
}
$displayCommentsCount = (int)($totalCommentsCount ?? count($comments));
?>
<script type="application/ld+json">
<?= $schemaJson ?>
</script>

<div class="blog-page">
    <div class="blog-container">
        <nav class="blog-breadcrumbs" aria-label="<?= sanitize(__('blog.common.breadcrumbs')) ?>">
            <a href="<?= sanitize(route('forum.index')) ?>" class="blog-breadcrumb__link"><i class="fa-solid fa-house"></i></a>
            <span class="blog-breadcrumb__sep"><i class="fa-solid fa-chevron-right"></i></span>
            <a href="<?= sanitize(route('blog.index')) ?>" class="blog-breadcrumb__link"><?= sanitize(__('blog.nav.blog')) ?></a>
            <?php if (!empty($categories)): ?>
                <?php $primaryCat = $categories[0]; ?>
                <span class="blog-breadcrumb__sep"><i class="fa-solid fa-chevron-right"></i></span>
                <a href="<?= sanitize(route('blog.category', ['slug' => $primaryCat->getSlug()])) ?>" class="blog-breadcrumb__link"><?= sanitize($primaryCat->getName()) ?></a>
            <?php endif; ?>
            <span class="blog-breadcrumb__sep"><i class="fa-solid fa-chevron-right"></i></span>
            <span class="blog-breadcrumb__current" aria-current="page"><?= sanitize($revision->getTitle()) ?></span>
        </nav>

        <div class="blog-article-layout">
            <article class="blog-article">
                <header class="blog-article__header">
                    <div class="blog-article__meta-badges">
                        <?php if (!empty($categories)): ?>
                            <div class="blog-article__categories">
                                <?php foreach ($categories as $cat): ?>
                                    <a href="<?= sanitize(route('blog.category', ['slug' => $cat->getSlug()])) ?>" class="blog-badge" data-cat-color="<?= sanitize($cat->getColor()) ?>">
                                        <?= sanitize($cat->getName()) ?>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if ($revision->isAiGenerated()): ?>
                            <span class="blog-ai-badge" title="<?= sanitize(__('blog.editor.is_ai_generated_help')) ?>">
                                <i class="fa-solid fa-robot"></i> <?= sanitize(__('blog.ai_generated')) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <h1 class="blog-article__title"><?= sanitize($revision->getTitle()) ?></h1>

                    <?php if ($revision->getExcerpt()): ?>
                        <p class="blog-article__lead"><?= sanitize($revision->getExcerpt()) ?></p>
                    <?php endif; ?>

                    <div class="blog-article__meta">
                        <div class="blog-article__author">
                            <?php if (function_exists('load_partial')): ?>
                                <?php load_partial('avatar', [
                                    'username' => $author['username'] ?? '',
                                    'avatarUrl' => $author['avatar'] ?? '',
                                    'size' => 44,
                                    'loading' => 'eager',
                                    'class' => 'rounded-full inline-flex',
                                ]); ?>
                            <?php elseif (!empty($author['avatar'])): ?>
                                <img src="<?= sanitize($author['avatar']) ?>" alt="<?= sanitize($author['username'] ?? '') ?>" class="blog-article__author-avatar" />
                            <?php else: ?>
                                <div class="blog-article__author-avatar blog-article__author-avatar--initial"><?= sanitize(strtoupper(substr($author['username'] ?? 'U', 0, 1))) ?></div>
                            <?php endif; ?>
                            <div class="blog-article__author-info">
                                <a href="<?= sanitize(route('blog.author', ['id' => $post->getAuthorId()])) ?>" class="blog-article__author-name"><?= sanitize($author['username'] ?? __('blog.common.anonymous_author')) ?></a>
                                <time class="blog-article__date" datetime="<?= sanitize($post->getPublishedAt() ?? $post->getCreatedAt()) ?>">
                                    <?= date('d.m.Y', strtotime($post->getPublishedAt() ?? $post->getCreatedAt())) ?>
                                </time>
                            </div>
                        </div>

                        <div class="blog-article__stats">
                            <span class="blog-article__stat"><i class="fa-regular fa-clock"></i> <?= $post->getReadingTime() ?> <?= sanitize(__('blog.common.min_read')) ?></span>
                            <span class="blog-article__stat"><i class="fa-regular fa-eye"></i> <?= $post->getViewCount() ?></span>
                        </div>
                    </div>
                </header>

                <div class="blog-article__cover-wrap" data-load-text="<?= sanitize(__('blog.common.load_image')) ?>" data-retry-text="<?= sanitize(__('blog.common.retry')) ?>" data-loading-text="<?= sanitize(__('blog.common.image_loading')) ?>">
                    <?php if ($revision->getCoverImagePath()): ?>
                        <img src="<?= sanitize($revision->getCoverImagePath()) ?>" alt="<?= sanitize($revision->getTitle()) ?>" class="blog-article__cover" data-cover-img loading="eager" />
                    <?php else: ?>
                        <?= render_blog_cover_placeholder($post->getId(), $revision->getTitle(), 'large') ?>
                    <?php endif; ?>
                </div>

                <div class="blog-article__reading-column">
                    <div class="blog-article__content user-content-typography">
                        <?= $renderedContent ?>
                    </div>

                    <?php if (!empty($tags)): ?>
                        <div class="blog-article__tags">
                            <span class="blog-article__tags-label"><i class="fa-solid fa-tags"></i> <?= sanitize(__('blog.common.tags')) ?>:</span>
                            <?php foreach ($tags as $tag): ?>
                                <a href="<?= sanitize(route('blog.tag', ['slug' => $tag->getSlug()])) ?>" class="blog-tag blog-tag--<?= sanitize($tag->getStyle()->value) ?>" data-tag-color="<?= sanitize($tag->getColor()) ?>">
                                    #<?= sanitize($tag->getName()) ?>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>

                    <div class="blog-article__share-bar">
                        <span class="blog-article__share-title"><?= sanitize(__('blog.common.share')) ?>:</span>
                        <a href="https://twitter.com/intent/tweet?url=<?= urlencode($currentUrl) ?>&text=<?= urlencode($revision->getTitle()) ?>" target="_blank" rel="noopener noreferrer" class="blog-share-btn blog-share-btn--twitter" aria-label="<?= sanitize(__('blog.share.twitter')) ?>">
                            <i class="fa-brands fa-x-twitter"></i>
                        </a>
                        <a href="https://www.facebook.com/sharer/sharer.php?u=<?= urlencode($currentUrl) ?>" target="_blank" rel="noopener noreferrer" class="blog-share-btn blog-share-btn--facebook" aria-label="<?= sanitize(__('blog.share.facebook')) ?>">
                            <i class="fa-brands fa-facebook-f"></i>
                        </a>
                        <a href="https://www.linkedin.com/sharing/share-offsite/?url=<?= urlencode($currentUrl) ?>" target="_blank" rel="noopener noreferrer" class="blog-share-btn blog-share-btn--linkedin" aria-label="<?= sanitize(__('blog.share.linkedin')) ?>">
                            <i class="fa-brands fa-linkedin-in"></i>
                        </a>
                        <button type="button" class="blog-share-btn blog-share-btn--copy" data-copy-url="<?= sanitize($currentUrl) ?>" data-success-msg="<?= sanitize(__('blog.common.copied')) ?>" data-error-msg="<?= sanitize(__('blog.common.copy_failed')) ?>" aria-label="<?= sanitize(__('blog.share.copy_link')) ?>">
                            <i class="fa-solid fa-link"></i>
                        </button>
                    </div>

                    <section class="blog-comments-section" id="comments">
                        <div class="blog-comments__header">
                            <h2 class="blog-comments__title">
                                <i class="fa-solid fa-comments"></i> <?= sanitize(__('blog.comments.title')) ?>
                                <span class="blog-comments__count">(<?= $displayCommentsCount ?>)</span>
                            </h2>
                        </div>

                        <?php if ($post->getCommentStatus() !== 'closed'): ?>
                            <div class="blog-comment-form-wrap">
                                <h3 class="blog-comment-form__title"><?= sanitize(__('blog.comments.write_comment')) ?></h3>
                                <form action="<?= sanitize(route('api.v1.blog.comments.add', ['id' => $post->getId()])) ?>" method="POST" class="blog-comment-form" data-blog-comment-form="true" novalidate data-no-inline-error
                                      data-msg-required="<?= sanitize(__('validation.field_required')) ?>"
                                      data-msg-email="<?= sanitize(__('validation.field_email')) ?>"
                                      data-msg-min-length="<?= sanitize(__('validation.field_min_length')) ?>">
                                    <div class="blog-comment-form-error hidden" data-form-error aria-live="assertive">
                                        <?= render_status_card([
                                            'type' => 'danger',
                                            'compact' => true,
                                            'icon' => 'fa-solid fa-triangle-exclamation',
                                            'title' => '',
                                            'message' => '',
                                            'class' => 'mb-3',
                                        ]) ?>
                                    </div>

                                    <div class="hidden" aria-hidden="true" hidden>
                                        <input type="text" name="website_url" tabindex="-1" autocomplete="off" />
                                        <input type="text" name="phone_number" tabindex="-1" autocomplete="off" />
                                    </div>

                                    <input type="hidden" name="parent_id" value="" id="comment-parent-id" />

                                    <?php if ($currentUser === null): ?>
                                        <?php if ($guestCommentsEnabled): ?>
                                            <div class="blog-form-row" id="blog-guest-fields">
                                                <div class="blog-form-group">
                                                    <label for="guest_name" class="blog-form-label"><i class="fa-solid fa-user" aria-hidden="true"></i> <?= sanitize(__('blog.comments.guest_name')) ?> *</label>
                                                    <input type="text" name="guest_name" id="guest_name" required class="blog-form-input" />
                                                    <div class="blog-comment-field-error hidden" data-field-error="guest_name" id="err-guest_name" aria-live="polite">
                                                        <?= render_status_card([
                                                            'type' => 'danger',
                                                            'compact' => true,
                                                            'icon' => 'fa-solid fa-circle-exclamation',
                                                            'title' => '',
                                                            'message' => '',
                                                            'class' => 'mt-2',
                                                        ]) ?>
                                                    </div>
                                                </div>
                                                <div class="blog-form-group">
                                                    <label for="guest_email" class="blog-form-label"><i class="fa-solid fa-envelope" aria-hidden="true"></i> <?= sanitize(__('blog.comments.guest_email')) ?> *</label>
                                                    <input type="email" name="guest_email" id="guest_email" required class="blog-form-input" />
                                                    <div class="blog-comment-field-error hidden" data-field-error="guest_email" id="err-guest_email" aria-live="polite">
                                                        <?= render_status_card([
                                                            'type' => 'danger',
                                                            'compact' => true,
                                                            'icon' => 'fa-solid fa-circle-exclamation',
                                                            'title' => '',
                                                            'message' => '',
                                                            'class' => 'mt-2',
                                                        ]) ?>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php else: ?>
                                            <p class="blog-comment-notice"><?= sanitize(__('blog.comments.guests_not_allowed')) ?> <a href="<?= sanitize(route('login')) ?>" class="blog-link"><?= sanitize(__('blog.common.login')) ?></a></p>
                                        <?php endif; ?>
                                    <?php endif; ?>

                                    <?php if ($currentUser !== null || $guestCommentsEnabled): ?>
                                        <div class="blog-form-group blog-form-group--anonymous">
                                            <label class="blog-anon-card" for="is_anonymous">
                                                <input type="checkbox" name="is_anonymous" id="is_anonymous" value="1" class="blog-anon-card__input sr-only" aria-describedby="is_anonymous_help" />
                                                <span class="blog-anon-card__icon" aria-hidden="true">
                                                    <i class="fa-solid fa-user-secret"></i>
                                                </span>
                                                <span class="blog-anon-card__content">
                                                    <span class="blog-anon-card__title"><?= sanitize(__('blog.comments.is_anonymous')) ?></span>
                                                    <small id="is_anonymous_help" class="blog-anon-card__desc blog-form-help"><?= sanitize(__('blog.comments.anonymous_help')) ?></small>
                                                </span>
                                                <span class="blog-anon-card__indicator" aria-hidden="true">
                                                    <i class="fa-solid fa-check blog-anon-card__check"></i>
                                                </span>
                                            </label>
                                        </div>

                                        <div class="blog-reply-indicator hidden" id="reply-indicator" hidden>
                                            <span class="blog-reply-indicator__text"><?= sanitize(__('blog.comments.reply')) ?>: <strong id="reply-target-name"></strong></span>
                                            <button type="button" class="blog-reply-indicator__cancel" id="btn-cancel-reply"><?= sanitize(__('blog.comments.cancel')) ?></button>
                                        </div>

                                        <div class="blog-form-group">
                                            <div class="blog-form-header">
                                                <label for="comment-content" class="blog-form-label"><i class="fa-solid fa-message" aria-hidden="true"></i> <?= sanitize(__('blog.comments.your_comment')) ?></label>
                                                <?php if (class_exists(\App\View\Theme\ThemeHookEngine::class)): ?>
                                                    <?php
                                                     $commentToolbarHtml = trim((string)\App\View\Theme\ThemeHookEngine::getInstance()->renderHook('blog_comment_toolbar', ['#comment-content', ['show_label' => true]]));
                                                    ?>
                                                    <?php if ($commentToolbarHtml !== ''): ?>
                                                        <div class="blog-comment-toolbar" role="toolbar" aria-label="<?= sanitize(__('blog.comments.toolbar')) ?>">
                                                            <?= $commentToolbarHtml ?>
                                                        </div>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </div>
                                            <textarea name="content" id="comment-content" required rows="4" placeholder="<?= sanitize(__('blog.comments.your_comment')) ?>" class="blog-form-textarea"></textarea>
                                            <div class="blog-comment-field-error hidden" data-field-error="content" id="err-comment-content" aria-live="polite">
                                                <?= render_status_card([
                                                    'type' => 'danger',
                                                    'compact' => true,
                                                    'icon' => 'fa-solid fa-circle-exclamation',
                                                    'title' => '',
                                                    'message' => '',
                                                    'class' => 'mt-2',
                                                ]) ?>
                                            </div>
                                        </div>

                                        <button type="submit" class="blog-btn blog-btn--primary">
                                            <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> <?= sanitize(__('blog.comments.submit')) ?>
                                        </button>
                                    <?php endif; ?>
                                </form>
                            </div>
                        <?php else: ?>
                            <div class="blog-comment-notice"><?= sanitize(__('blog.comments.closed')) ?></div>
                        <?php endif; ?>

                        <div class="blog-comments-tree">
                            <?php if (empty($comments)): ?>
                                <?= render_status_card([
                                    'variant' => 'neutral',
                                    'compact' => true,
                                    'icon' => 'fa-regular fa-comment-dots',
                                    'title' => __('blog.comments.no_comments_yet'),
                                ]) ?>
                            <?php else: ?>
                                <?php
                                $renderCommentTree = function (array $commentList, int $depth = 0) use (&$renderCommentTree, $isModerator, $post) {
                                    foreach ($commentList as $c):
                                        $isAnonymous = method_exists($c, 'isAnonymous') && $c->isAnonymous();
                                        $authorName = $isAnonymous
                                            ? __('blog.common.anonymous_author')
                                            : ($c->getUserId() ? ($c->getAuthorData()['username'] ?? __('blog.common.anonymous_author')) : ($c->getGuestName() ?: __('blog.common.guest')));
                                        $authorAvatar = $isAnonymous ? '' : ($c->getUserId() ? ($c->getAuthorData()['avatar'] ?? '') : '');
                                        $clampedDepth = min(2, $depth);
                                        ?>
                                        <div class="blog-comment blog-comment--depth-<?= $clampedDepth ?><?= $isAnonymous ? ' blog-comment--anonymous' : '' ?>" id="comment-<?= $c->getId() ?>">
                                            <div class="blog-comment__avatar-wrap">
                                                <?php if ($isAnonymous): ?>
                                                    <div class="blog-comment__avatar blog-comment__avatar--anonymous"><i class="fa-solid fa-user-secret" aria-hidden="true"></i></div>
                                                <?php elseif (function_exists('load_partial')): ?>
                                                    <?php load_partial('avatar', [
                                                                'username' => $authorName,
                                                                'avatarUrl' => $authorAvatar,
                                                                'size' => 36,
                                                                'loading' => 'lazy',
                                                                'class' => 'rounded-full inline-flex',
                                                            ]); ?>
                                                <?php elseif ($authorAvatar): ?>
                                                    <img src="<?= sanitize($authorAvatar) ?>" alt="<?= sanitize($authorName) ?>" class="blog-comment__avatar" />
                                                <?php else: ?>
                                                    <div class="blog-comment__avatar blog-comment__avatar--initial"><?= sanitize(strtoupper(substr($authorName, 0, 1))) ?></div>
                                                <?php endif; ?>
                                            </div>

                                            <div class="blog-comment__body">
                                                <div class="blog-comment__meta">
                                                    <strong class="blog-comment__author"><?= sanitize($authorName) ?></strong>
                                                    <?php if ($isModerator && $isAnonymous && $c->getUserId()): ?>
                                                        <span class="blog-comment__moderator-note" title="<?= sanitize(__('blog.comments.anonymous_moderation_note', ['username' => $c->getAuthorData()['username'] ?? ''])) ?>"><i class="fa-solid fa-user-shield" aria-hidden="true"></i></span>
                                                    <?php endif; ?>
                                                    <?php if ($isModerator && !$isAnonymous && $c->getGuestEmail()): ?>
                                                        <span class="blog-comment__email">(<?= sanitize($c->getGuestEmail()) ?>)</span>
                                                    <?php endif; ?>
                                                    <time class="blog-comment__date"><?= date('d.m.Y H:i', strtotime($c->getCreatedAt())) ?></time>
                                                </div>

                                                <div class="blog-comment__text">
                                                    <?php
                                                            $commentRaw = nl2br(sanitize($c->getContent()));
                                        $commentRendered = class_exists(\App\Events\Hook::class)
                                            ? (string)\App\Events\Hook::applyFilters('blog.comment.content.filter', $commentRaw, ['comment_id' => $c->getId(), 'user_id' => $c->getUserId(), 'tenant_id' => $c->getTenantId()])
                                            : $commentRaw;
                                        ?>
                                                    <?= $commentRendered ?>
                                                </div>

                                                <?php if ($post->getCommentStatus() !== 'closed'): ?>
                                                    <div class="blog-comment__actions">
                                                        <button type="button" class="blog-comment__reply-btn" data-reply-to="<?= $c->getId() ?>" data-author-name="<?= sanitize($authorName) ?>">
                                                            <i class="fa-solid fa-reply" aria-hidden="true"></i> <?= sanitize(__('blog.comments.reply')) ?>
                                                        </button>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                        </div>

                                        <?php if (!empty($c->getReplies())): ?>
                                            <div class="blog-comment__replies">
                                                <?php $renderCommentTree($c->getReplies(), $depth + 1); ?>
                                            </div>
                                        <?php endif; ?>
                                <?php
                                    endforeach;
                                };
$renderCommentTree($comments, 0);
?>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>
            </article>
        </div>
    </div>
</div>
