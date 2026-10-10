<?php

declare(strict_types=1);

\App\View\Theme\StyleLoader::getInstance()
    ->enqueue('blog_css')
    ->enqueue('blog_editor_js')
    ->enqueue('rich_editor_css')
    ->enqueue('rich_editor_js')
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
$errorMessage = (string)($error ?? '');
?>
<div class="blog-page">
    <div class="blog-container">
        <div class="blog-editor-wrapper" data-blog-editor="true" data-post-id="<?= $postId ?? '' ?>" data-version="<?= $version ?>" data-autosave-url="<?= sanitize(route('api.v1.blog.autosave')) ?>" data-preview-url="<?= sanitize(route('api.v1.blog.preview')) ?>" data-upload-url="<?= sanitize(route('api.v1.blog.media.upload')) ?>" data-error-title="<?= sanitize(__('blog.editor.error_title')) ?>" data-validation-title="<?= sanitize(__('blog.editor.validation_title')) ?>" data-title-required="<?= sanitize(__('blog.validation.title_required')) ?>" data-content-required="<?= sanitize(__('blog.editor.content_required')) ?>" data-save-error="<?= sanitize(__('blog.editor.save_error')) ?>" data-upload-error="<?= sanitize(__('blog.editor.upload_error')) ?>">
            <form action="<?= sanitize(route('blog.author.save')) ?>" method="POST" id="blog-editor-form" class="blog-editor-form" hx-boost="false" novalidate>
                <?= csrf_field() ?>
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

                <div id="blog-editor-status" class="blog-editor-status <?= $errorMessage === '' ? 'hidden' : '' ?>" data-blog-editor-status aria-live="assertive">
                    <?= render_status_card([
                        'type' => 'danger',
                        'compact' => true,
                        'icon' => 'fa-solid fa-triangle-exclamation',
                        'title' => __('blog.editor.error_title'),
                        'message' => $errorMessage,
                        'class' => 'mb-4',
                    ]) ?>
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

                            <?= (new \App\View\Components\Forum\RichEditorComponent())->render([
                                'name' => 'content',
                                'id' => 'blogContentEditor',
                                'textarea_id' => 'article-content',
                                'value' => $revision ? localized_value($revision->getContent()) : '',
                                'placeholder' => (string)__('blog.editor.content_placeholder'),
                                'min_height' => '420px',
                                'preview_url' => route('api.v1.blog.preview'),
                                'upload_url' => route('api.v1.blog.media.upload'),
                                'upload_role' => 'inline',
                                'allow_media' => true,
                                'allow_embeds' => true,
                                'allow_spoilers' => true,
                                'allow_tables' => true,
                                'allow_source_mode' => true,
                                'show_preview' => true,
                            ]) ?>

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
                                <div class="blog-cover-preview" id="cover-preview-box" data-bg-image="<?= ($revision && $revision->getCoverImagePath()) ? sanitize($revision->getCoverImagePath()) : '' ?>">
                                    <div class="blog-cover-preview__overlay">
                                        <label for="cover-file-input" class="blog-btn blog-btn--sm blog-btn--primary">
                                            <i class="fa-solid fa-upload"></i> <?= sanitize(__('blog.editor.upload_cover')) ?>
                                        </label>
                                        <input type="file" id="cover-file-input" class="hidden" hidden accept="image/*" />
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
                                        <span class="blog-cat-dot" data-bg-color="<?= sanitize($cat->getColor()) ?>"></span>
                                        <span class="blog-cat-text"><?= sanitize($cat->getName()) ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="blog-widget blog-widget--editor blog-widget--tags" id="blog-tags-widget" data-blog-tags-widget="true" data-remove-label="<?= sanitize(__('blog.editor.tag_remove')) ?>" data-move-left-label="<?= sanitize(__('blog.editor.tag_move_left')) ?>" data-move-right-label="<?= sanitize(__('blog.editor.tag_move_right')) ?>" data-empty-label="<?= sanitize(__('blog.editor.tag_empty')) ?>" data-count-pattern="<?= sanitize(__('blog.editor.tags_count')) ?>">
                            <div class="blog-widget__header">
                                <h3 class="blog-widget__title"><i class="fa-solid fa-tags"></i> <?= sanitize(__('blog.editor.tag_input')) ?></h3>
                                <span class="blog-tag-count" id="blog-tag-count" aria-live="polite"></span>
                            </div>
                            <div class="blog-tag-preview-panel" id="blog-tag-preview-panel" aria-label="<?= sanitize(__('blog.editor.tag_input')) ?>">
                                <div class="blog-tag-preview-list" id="blog-tag-preview-list" role="list"></div>
                                <div class="blog-tag-preview-empty" id="blog-tag-preview-empty">
                                    <span class="blog-tag-preview-empty-text"><?= sanitize(__('blog.editor.tag_empty')) ?></span>
                                </div>
                            </div>
                            <div class="blog-tag-input-wrap">
                                <input type="text" name="tags" id="article-tags" value="<?= sanitize(implode(', ', $selectedTagNames)) ?>" placeholder="<?= sanitize(__('blog.editor.tag_placeholder')) ?>" class="blog-form-input" autocomplete="off" />
                            </div>
                            <div class="blog-tag-toolbar">
                                <p class="blog-form-help blog-tag-help"><?= sanitize(__('blog.editor.tag_preview_help')) ?></p>
                                <button type="button" class="blog-tag-clear-btn" id="blog-tag-clear-btn" title="<?= sanitize(__('blog.editor.tag_clear_all')) ?>">
                                    <i class="fa-solid fa-trash-can"></i>
                                    <span><?= sanitize(__('blog.editor.tag_clear_all')) ?></span>
                                </button>
                            </div>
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
