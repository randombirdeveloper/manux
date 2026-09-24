<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('blog_css')
    ->enqueue('blog_editor_js')
    ->enqueue('sweetalert2')
    ->enqueue('sweetalert2_js');

$post = $post ?? null;
$revision = $revision ?? null;
$categories = $categories ?? [];
$tags = $tags ?? [];
$selectedCategoryIds = $selectedCategoryIds ?? [];
$selectedTagNames = $selectedTagNames ?? [];
$isNew = (bool)($isNew ?? ($post === null));
$postId = $post ? $post->getId() : null;
$version = $revision ? $revision->getVersion() : 1;
?>
<div class="blog-page">
    <div class="blog-container">
        <div class="blog-editor-wrapper" data-blog-editor="true" data-post-id="<?= $postId ?? '' ?>" data-version="<?= $version ?>" data-autosave-url="<?= sanitize(route('api.v1.blog.autosave')) ?>" data-preview-url="<?= sanitize(route('api.v1.blog.preview')) ?>" data-upload-url="<?= sanitize(route('api.v1.blog.media.upload')) ?>">
            <form action="<?= sanitize(route('blog.author.save')) ?>" method="POST" id="blog-editor-form" class="blog-editor-form">
                <?php if ($postId !== null): ?>
                    <input type="hidden" name="post_id" value="<?= $postId ?>" />
                    <input type="hidden" name="version" value="<?= $version ?>" id="blog-editor-version" />
                <?php endif; ?>

                <div class="blog-editor-topbar">
                    <div class="blog-editor-topbar__left">
                        <a href="<?= sanitize(route('blog.author.my_posts')) ?>" class="blog-btn blog-btn--ghost" id="btn-back-to-posts">
                            <i class="fa-solid fa-arrow-left"></i> <?= sanitize(__('blog.author.my_articles')) ?>
                        </a>
                        <span class="blog-editor-autosave-badge" id="autosave-status" aria-live="polite">
                            <i class="fa-solid fa-cloud"></i> <span><?= sanitize(__('blog.editor.auto_saved')) ?></span>
                        </span>
                    </div>

                    <div class="blog-editor-topbar__right">
                        <button type="button" class="blog-btn blog-btn--ghost" id="btn-toggle-preview">
                            <i class="fa-solid fa-columns"></i> <?= sanitize(__('blog.author.preview')) ?>
                        </button>
                        <button type="submit" class="blog-btn blog-btn--primary" id="btn-save-draft">
                            <i class="fa-solid fa-floppy-disk"></i> <?= sanitize(__('blog.editor.save_draft')) ?>
                        </button>
                    </div>
                </div>

                <div class="blog-editor-grid">
                    <div class="blog-editor-main">
                        <?php
                        $blogMultiLangTabs = \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('blog_editor_content_tabs', ['revision' => $revision ?? null]);
                        ?>
                        <?php if ($blogMultiLangTabs !== ''): ?>
                            <?= $blogMultiLangTabs ?>
                        <?php else: ?>
                            <div class="blog-editor-title-wrap">
                                <input type="text" name="title" id="article-title" required value="<?= sanitize($revision ? localized_value($revision->getTitle()) : '') ?>" placeholder="<?= sanitize(__('blog.editor.title_placeholder')) ?>" class="blog-editor-title-input" autocomplete="off" />
                            </div>

                            <div class="blog-editor-toolbar" role="toolbar" aria-label="<?= sanitize(__('blog.editor.markdown_help')) ?>">
                                <button type="button" class="blog-tb-btn" data-format="bold" title="<?= sanitize(__('blog.editor.bold')) ?>"><i class="fa-solid fa-bold"></i></button>
                                <button type="button" class="blog-tb-btn" data-format="italic" title="<?= sanitize(__('blog.editor.italic')) ?>"><i class="fa-solid fa-italic"></i></button>
                                <button type="button" class="blog-tb-btn" data-format="heading" title="<?= sanitize(__('blog.editor.heading')) ?>"><i class="fa-solid fa-heading"></i></button>
                                <span class="blog-tb-sep"></span>
                                <button type="button" class="blog-tb-btn" data-format="quote" title="<?= sanitize(__('blog.editor.quote')) ?>"><i class="fa-solid fa-quote-left"></i></button>
                                <button type="button" class="blog-tb-btn" data-format="code" title="<?= sanitize(__('blog.editor.code')) ?>"><i class="fa-solid fa-code"></i></button>
                                <button type="button" class="blog-tb-btn" data-format="link" title="<?= sanitize(__('blog.editor.link')) ?>"><i class="fa-solid fa-link"></i></button>
                                <button type="button" class="blog-tb-btn" data-format="image" title="<?= sanitize(__('blog.editor.image')) ?>"><i class="fa-solid fa-image"></i></button>
                                <input type="file" id="inline-image-file-input" style="display:none;" accept="image/*" />
                            </div>

                            <div class="blog-editor-body-split" id="editor-body-container">
                                <div class="blog-editor-pane blog-editor-pane--write">
                                    <textarea name="content" id="article-content" rows="18" placeholder="<?= sanitize(__('blog.editor.content_placeholder')) ?>" class="blog-editor-textarea"><?= sanitize($revision ? localized_value($revision->getContent()) : '') ?></textarea>
                                </div>
                                <div class="blog-editor-pane blog-editor-pane--preview user-content-typography" id="editor-live-preview" style="display: none;"></div>
                            </div>

                            <div class="blog-editor-excerpt-wrap">
                                <label for="article-excerpt" class="blog-form-label"><?= sanitize(__('blog.editor.excerpt')) ?></label>
                                <textarea name="excerpt" id="article-excerpt" rows="2" placeholder="<?= sanitize(__('blog.editor.excerpt_placeholder')) ?>" class="blog-form-textarea"><?= sanitize($revision ? localized_value($revision->getExcerpt() ?? '') : '') ?></textarea>
                            </div>
                        <?php endif; ?>
                    </div>

                    <aside class="blog-editor-sidebar">
                        <div class="blog-widget blog-widget--editor">
                            <h3 class="blog-widget__title"><i class="fa-solid fa-image"></i> <?= sanitize(__('blog.editor.cover_image')) ?></h3>
                            <div class="blog-cover-picker">
                                <input type="hidden" name="cover_image_path" id="cover-image-path" value="<?= sanitize($revision ? ($revision->getCoverImagePath() ?? '') : '') ?>" />
                                <div class="blog-cover-preview" id="cover-preview-box" style="<?= ($revision && $revision->getCoverImagePath()) ? 'background-image: url(' . sanitize($revision->getCoverImagePath()) . ');' : '' ?>">
                                    <div class="blog-cover-preview__overlay">
                                        <label for="cover-file-input" class="blog-btn blog-btn--sm blog-btn--primary">
                                            <i class="fa-solid fa-upload"></i> <?= sanitize(__('blog.editor.upload_cover')) ?>
                                        </label>
                                        <input type="file" id="cover-file-input" style="display:none;" accept="image/*" />
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="blog-widget blog-widget--editor">
                            <h3 class="blog-widget__title"><i class="fa-solid fa-folder"></i> <?= sanitize(__('blog.editor.category_select')) ?></h3>
                            <div class="blog-categories-selector">
                                <?php foreach ($categories as $cat): ?>
                                    <label class="blog-checkbox-label">
                                        <input type="checkbox" name="category_ids[]" value="<?= $cat->getId() ?>" <?= in_array($cat->getId(), $selectedCategoryIds, true) ? 'checked' : '' ?> />
                                        <span class="blog-checkbox-custom"></span>
                                        <span class="blog-cat-dot" style="background-color: <?= sanitize($cat->getColor()) ?>;"></span>
                                        <span class="blog-cat-text"><?= sanitize($cat->getName()) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="blog-widget blog-widget--editor">
                            <h3 class="blog-widget__title"><i class="fa-solid fa-tags"></i> <?= sanitize(__('blog.editor.tag_input')) ?></h3>
                            <input type="text" name="tags" id="article-tags" value="<?= sanitize(implode(', ', $selectedTagNames)) ?>" placeholder="<?= sanitize(__('blog.editor.tag_placeholder')) ?>" class="blog-form-input" />
                        </div>

                        <div class="blog-widget blog-widget--editor">
                            <h3 class="blog-widget__title"><i class="fa-solid fa-robot"></i> <?= sanitize(__('blog.editor.is_ai_generated')) ?></h3>
                            <input type="hidden" name="is_ai_generated" value="0" />
                            <label class="blog-checkbox-label">
                                <input type="checkbox" name="is_ai_generated" id="article-is-ai-generated" value="1" <?= ($revision && $revision->isAiGenerated()) ? 'checked' : '' ?> />
                                <span class="blog-checkbox-custom"></span>
                                <span class="blog-cat-text"><?= sanitize(__('blog.editor.is_ai_generated')) ?></span>
                            </label>
                            <p class="blog-form-help"><?= sanitize(__('blog.editor.is_ai_generated_help')) ?></p>
                        </div>
                    </aside>
                </div>
            </form>
        </div>
    </div>
</div>
