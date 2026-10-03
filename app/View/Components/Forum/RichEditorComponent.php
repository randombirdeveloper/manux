<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Infrastructure\Services\Markdown\HtmlToMarkdownConverter;
use App\View\Components\AbstractComponent;
use App\View\Theme\ThemeHookEngine;

final class RichEditorComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'rich-editor';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'pen-to-square';
    }

    public function getDefaultProps(): array
    {
        return [
            'name' => 'content', 'id' => '', 'value' => '', 'placeholder' => '',
            'rows' => 6, 'min_height' => '220px', 'allow_media' => true,
            'allow_embeds' => true, 'allow_spoilers' => true, 'allow_tables' => true,
            'allow_mentions' => true, 'allow_source_mode' => true, 'show_preview' => true,
            'draft_key' => '', 'content_format' => 'markdown_v1',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'name' => 'text', 'editor_placeholder' => 'text', 'rows' => 'integer',
            'min_height' => 'text', 'allow_media' => 'boolean', 'allow_embeds' => 'boolean',
            'allow_spoilers' => 'boolean', 'allow_tables' => 'boolean', 'show_preview' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $name = htmlspecialchars((string)($p['name'] ?? 'content'), ENT_QUOTES, 'UTF-8');
        $id = htmlspecialchars((string)($p['id'] !== '' ? $p['id'] : 'rich-editor-' . bin2hex(random_bytes(4))), ENT_QUOTES, 'UTF-8');
        $rawValue = (string)($p['value'] ?? ($slots['content'] ?? ''));
        $contentFormat = (string)($p['content_format'] ?? 'markdown_v1');

        if ($contentFormat === 'legacy_auto' || (str_contains($rawValue, '<') && str_contains($rawValue, '>'))) {
            $rawValue = HtmlToMarkdownConverter::convert($rawValue);
        }

        $placeholder = htmlspecialchars((string)($p['placeholder'] !== '' ? $p['placeholder'] : __('messages.write_your_reply')), ENT_QUOTES, 'UTF-8');
        $minHeight = htmlspecialchars((string)($p['min_height'] ?? '220px'), ENT_QUOTES, 'UTF-8');

        $allowMedia = !empty($p['allow_media']);
        $allowEmbeds = !empty($p['allow_embeds']);
        $allowSpoilers = !empty($p['allow_spoilers']);
        $allowTables = !empty($p['allow_tables']);
        $showPreview = !empty($p['show_preview']);
        $allowSource = !empty($p['allow_source_mode']);

        $labelKeys = [
            'bold', 'italic', 'underline', 'strike', 'code', 'quote', 'heading',
            'bullet_list', 'ordered_list', 'task_list', 'align', 'align_left', 'align_center', 'align_right', 'align_justify',
            'insert_table', 'insert_video', 'insert_spoiler', 'upload_image', 'emoji_picker', 'preview', 'write',
            'source_mode', 'visual_mode', 'tab_visual', 'tab_markdown', 'tab_preview', 'tab_write',
            'mode_visual', 'mode_markdown', 'mode_preview', 'link', 'link_prompt', 'image_prompt', 'video_prompt',
            'spoiler_prompt', 'table_rows_prompt', 'table_cols_prompt', 'cancel', 'insert',
            'synced', 'syncing', 'sync_error', 'parse_error', 'network_error',
            'preview_ready', 'preview_updating', 'preview_empty', 'preview_error',
            'retry', 'format_markdown', 'drag_drop_hint', 'words', 'characters',
            'text_style', 'format_paragraph', 'format_h1', 'format_h2', 'format_h3', 'format_h4',
            'code_language', 'code_select_language',
        ];
        $labels = [];
        $prefix = 'plugins.rich_editor.';
        foreach ($labelKeys as $k) {
            $labels[$k] = sanitize((string)__($prefix . $k));
        }
        $labels['link_prompt_title'] = sanitize((string)__('threads.link_prompt_title'));
        $labels['link_prompt_placeholder'] = sanitize((string)__('threads.link_prompt_placeholder'));
        $labels['video_prompt_title'] = (string)($labels['insert_video'] ?? '');
        $labels['spoiler_prompt_title'] = (string)($labels['insert_spoiler'] ?? '');

        $extraHooks = '';
        if (class_exists(ThemeHookEngine::class) && ($id === 'thread-reply-editor' || $id === 'reply-editor')) {
            $rawHook = (string)ThemeHookEngine::getInstance()->renderHook('reply_editor_toolbar', [$id]);
            $extraHooks = preg_replace('/<div[^>]*class=[\'"][^\'"]*rich-editor-toolbar[^\'"]*[\'"][^>]*>([\s\S]*?)<\/div>/i', '$1', $rawHook) ?? $rawHook;
        }

        if (class_exists(\App\View\Theme\StyleLoader::class)) {
            \App\View\Theme\StyleLoader::getInstance()
                ->enqueue('rich_editor_css')
                ->enqueue('rich_editor_js');
        }

        $toolbarButtons = $this->buildToolbarButtons($labels, $allowMedia, $allowEmbeds, $allowSpoilers, $allowTables, $allowSource, $showPreview, $extraHooks);
        $previewUrl = sanitize($this->resolveRoute('api.v1.post.markdown.preview', $this->resolveRoute('api.v1.markdown.preview', '/api/v1/markdown/preview')));
        $uploadUrl = sanitize($this->resolveRoute('api.v1.attachments.store', '/api/v1/attachments'));
        $importUrl = sanitize($this->resolveRoute('api.v1.attachments.import', '/api/v1/attachments/import'));
        $mentionUrl = sanitize($this->resolveRoute('api.v1.users.mention_search', '/api/v1/users/mention-search'));
        $emojiUrl = sanitize($this->resolveRoute('api.v1.emojis', '/api/v1/emojis'));
        $labelsJson = htmlspecialchars((string)json_encode($labels, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');

        $textareaId = (string)($p['textarea_id'] ?? ($id === 'thread-reply-editor' ? 'thread-reply-textarea' : $name));
        $labelPreviewEmpty = (string)($labels['preview_empty'] ?? '');
        $labelFormatMarkdown = (string)($labels['format_markdown'] ?? '');
        $labelModeVisual = (string)($labels['mode_visual'] ?? '');
        $labelSynced = (string)($labels['synced'] ?? '');
        $labelDragDropHint = (string)($labels['drag_drop_hint'] ?? '');
        $labelWords = (string)($labels['words'] ?? '');
        $labelCharacters = (string)($labels['characters'] ?? '');

        return "<div class='rich-editor-container'
            data-rich-editor='true'
            id='{$id}'
            data-preview-url='{$previewUrl}'
            data-upload-url='{$uploadUrl}'
            data-import-url='{$importUrl}'
            data-mention-url='{$mentionUrl}'
            data-emoji-url='{$emojiUrl}'
            data-active-tab='visual'
            data-i18n='{$labelsJson}'
            data-swal-link-title='{$labels['link_prompt_title']}'
            data-swal-link-placeholder='{$labels['link_prompt_placeholder']}'
            data-swal-video-title='{$labels['video_prompt_title']}'
            data-swal-spoiler-title='{$labels['spoiler_prompt_title']}'>
            <input type='hidden' name='content_format' value='markdown_v1' data-rich-editor-format='true'>
            {$toolbarButtons}
            <div class='rich-editor-body'>
                <div class='rich-editor-split-grid' data-rich-editor-grid='true'>
                    <div class='rich-editor-pane rich-editor-pane--visual is-active' data-pane='visual' data-rich-editor-pane='visual'>
                        <div class='rich-editor-visual-surface'
                            style='min-height: {$minHeight};'
                            data-rich-editor-visual='true'
                            data-rich-editor-surface='true'
                            tabindex='0'
                            role='textbox'
                            aria-multiline='true'></div>
                    </div>
                    <div class='rich-editor-pane rich-editor-pane--markdown' data-pane='markdown' data-rich-editor-pane='markdown'>
                        <textarea name='{$name}'
                            id=\"{$textareaId}\"
                            class='rich-editor-source-textarea'
                            style='min-height: {$minHeight};'
                            data-rich-editor-source='true'
                            data-rich-editor-surface='true'
                            placeholder='{$placeholder}'>" . htmlspecialchars($rawValue, ENT_QUOTES, 'UTF-8') . "</textarea>
                    </div>
                    <div class='rich-editor-pane rich-editor-pane--preview' data-pane='preview' data-rich-editor-pane='preview'>
                        <div class='rich-editor-preview-surface'
                            style='min-height: {$minHeight};'
                            data-rich-editor-preview='true'
                            aria-live='polite'>
                            <div class='rich-editor-preview-placeholder'>
                                <i class='fa-solid fa-eye-slash'></i>
                                <span>{$labelPreviewEmpty}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class='rich-editor-footer'>
                <div class='rich-editor-footer-left'>
                    <span class='rich-editor-chip rich-editor-chip--format'>
                        <i class='fa-brands fa-markdown text-primary'></i>{$labelFormatMarkdown}
                    </span>
                    <span class='rich-editor-chip rich-editor-chip--mode'>
                        <span data-rich-editor-mode-label='true'>{$labelModeVisual}</span>
                    </span>
                    <span class='rich-editor-chip rich-editor-chip--status' data-preview-status='ready' aria-live='polite'>
                        <span class='rich-editor-indicator' data-status='ready' data-preview-indicator='true'></span>
                        <span data-preview-status-text='true'>{$labelSynced}</span>
                    </span>
                    <span class='rich-editor-chip rich-editor-chip--hint'>
                        <i class='fa-solid fa-cloud-arrow-up'></i>{$labelDragDropHint}
                    </span>
                </div>
                <div class='rich-editor-footer-right'>
                    <span class='rich-editor-chip rich-editor-chip--counter' data-count-words='0'>0 {$labelWords}</span>
                    <span class='rich-editor-chip rich-editor-chip--counter' data-count-chars='0'>0 {$labelCharacters}</span>
                </div>
            </div>
        </div>";
    }

    private function buildToolbarButtons(
        array $labels,
        bool $allowMedia,
        bool $allowEmbeds,
        bool $allowSpoilers,
        bool $allowTables,
        bool $allowSource,
        bool $showPreview,
        string $extraHooks
    ): string {
        $buttons = "<div class='rich-editor-toolbar' data-rich-editor-toolbar='true'>
            <div class='rich-editor-toolbar-left'>
                <div class='rich-editor-btn-group'>
                    <button type='button' class='rich-editor-tool-btn' data-action='bold' title='{$labels['bold']}' aria-label='{$labels['bold']}'><i class='fa-solid fa-bold'></i></button>
                    <button type='button' class='rich-editor-tool-btn' data-action='italic' title='{$labels['italic']}' aria-label='{$labels['italic']}'><i class='fa-solid fa-italic'></i></button>
                    <button type='button' class='rich-editor-tool-btn' data-action='underline' title='{$labels['underline']}' aria-label='{$labels['underline']}'><i class='fa-solid fa-underline'></i></button>
                    <button type='button' class='rich-editor-tool-btn' data-action='strike' title='{$labels['strike']}' aria-label='{$labels['strike']}'><i class='fa-solid fa-strikethrough'></i></button>
                </div>
                <span class='rich-editor-divider'></span>
                <div class='rich-editor-btn-group'>
                    <div class='rich-editor-dropdown' data-rich-editor-dropdown='heading'>
                        <button type='button' class='rich-editor-dropdown-btn' data-dropdown-trigger='heading' title='{$labels['text_style']}' aria-label='{$labels['text_style']}' aria-haspopup='true' aria-expanded='false'>
                            <i class='fa-solid fa-heading'></i>
                            <span class='rich-editor-dropdown-label' data-heading-label='true'>{$labels['format_paragraph']}</span>
                            <i class='fa-solid fa-chevron-down rich-editor-dropdown-chevron'></i>
                        </button>
                        <div class='rich-editor-dropdown-menu' role='menu' data-dropdown-menu='heading'>
                            <button type='button' class='rich-editor-dropdown-item' data-action='format-p' role='menuitem'><span class='rich-editor-dropdown-item-title'>{$labels['format_paragraph']}</span><span class='rich-editor-dropdown-item-badge'>P</span></button>
                            <button type='button' class='rich-editor-dropdown-item' data-action='format-h1' role='menuitem'><span class='rich-editor-dropdown-item-title'>{$labels['format_h1']}</span><span class='rich-editor-dropdown-item-badge'>H1</span></button>
                            <button type='button' class='rich-editor-dropdown-item' data-action='format-h2' role='menuitem'><span class='rich-editor-dropdown-item-title'>{$labels['format_h2']}</span><span class='rich-editor-dropdown-item-badge'>H2</span></button>
                            <button type='button' class='rich-editor-dropdown-item' data-action='format-h3' role='menuitem'><span class='rich-editor-dropdown-item-title'>{$labels['format_h3']}</span><span class='rich-editor-dropdown-item-badge'>H3</span></button>
                            <button type='button' class='rich-editor-dropdown-item' data-action='format-h4' role='menuitem'><span class='rich-editor-dropdown-item-title'>{$labels['format_h4']}</span><span class='rich-editor-dropdown-item-badge'>H4</span></button>
                        </div>
                    </div>
                    <button type='button' class='rich-editor-tool-btn' data-action='quote' title='{$labels['quote']}' aria-label='{$labels['quote']}'><i class='fa-solid fa-quote-left'></i></button>
                    <button type='button' class='rich-editor-tool-btn' data-action='code' title='{$labels['code']}' aria-label='{$labels['code']}'><i class='fa-solid fa-code'></i></button>
                </div>
                <span class='rich-editor-divider'></span>
                <div class='rich-editor-btn-group'>
                    <button type='button' class='rich-editor-tool-btn' data-action='bullet-list' title='{$labels['bullet_list']}' aria-label='{$labels['bullet_list']}'><i class='fa-solid fa-list-ul'></i></button>
                    <button type='button' class='rich-editor-tool-btn' data-action='ordered-list' title='{$labels['ordered_list']}' aria-label='{$labels['ordered_list']}'><i class='fa-solid fa-list-ol'></i></button>
                    <button type='button' class='rich-editor-tool-btn' data-action='task-list' title='{$labels['task_list']}' aria-label='{$labels['task_list']}'><i class='fa-solid fa-list-check'></i></button>
                    <div class='rich-editor-dropdown' data-rich-editor-dropdown='align'>
                        <button type='button' class='rich-editor-tool-btn' data-dropdown-trigger='align' title='{$labels['align']}' aria-label='{$labels['align']}' aria-haspopup='true' aria-expanded='false'>
                            <i class='fa-solid fa-align-left' data-align-icon='true'></i>
                        </button>
                        <div class='rich-editor-dropdown-menu rich-editor-dropdown-menu--compact' role='menu' data-dropdown-menu='align'>
                            <button type='button' class='rich-editor-dropdown-item' data-action='align-left' role='menuitem' title='{$labels['align_left']}'><i class='fa-solid fa-align-left'></i><span>{$labels['align_left']}</span></button>
                            <button type='button' class='rich-editor-dropdown-item' data-action='align-center' role='menuitem' title='{$labels['align_center']}'><i class='fa-solid fa-align-center'></i><span>{$labels['align_center']}</span></button>
                            <button type='button' class='rich-editor-dropdown-item' data-action='align-right' role='menuitem' title='{$labels['align_right']}'><i class='fa-solid fa-align-right'></i><span>{$labels['align_right']}</span></button>
                            <button type='button' class='rich-editor-dropdown-item' data-action='align-justify' role='menuitem' title='{$labels['align_justify']}'><i class='fa-solid fa-align-justify'></i><span>{$labels['align_justify']}</span></button>
                        </div>
                    </div>
                </div>
                <span class='rich-editor-divider'></span>
                <div class='rich-editor-btn-group'>
                    <button type='button' class='rich-editor-tool-btn' data-action='link' title='{$labels['link']}' aria-label='{$labels['link']}'><i class='fa-solid fa-link'></i></button>";

        if ($allowTables) $buttons .= "<button type='button' class='rich-editor-tool-btn' data-action='insert-table' title='{$labels['insert_table']}' aria-label='{$labels['insert_table']}'><i class='fa-solid fa-table'></i></button>";
        if ($allowSpoilers) $buttons .= "<button type='button' class='rich-editor-tool-btn' data-action='insert-spoiler' title='{$labels['insert_spoiler']}' aria-label='{$labels['insert_spoiler']}'><i class='fa-solid fa-eye-slash'></i></button>";
        if ($allowEmbeds) $buttons .= "<button type='button' class='rich-editor-tool-btn' data-action='insert-video' title='{$labels['insert_video']}' aria-label='{$labels['insert_video']}'><i class='fa-solid fa-video'></i></button>";
        if ($allowMedia) $buttons .= "<button type='button' class='rich-editor-tool-btn' data-action='upload-image' title='{$labels['upload_image']}' aria-label='{$labels['upload_image']}'><i class='fa-solid fa-image'></i></button>";
        $buttons .= "<button type='button' class='rich-editor-tool-btn' data-action='emoji-picker' title='{$labels['emoji_picker']}' aria-label='{$labels['emoji_picker']}'><i class='fa-solid fa-face-smile'></i></button></div>";

        if ($extraHooks !== '') {
            $buttons .= "<div class='rich-editor-btn-group'>{$extraHooks}</div>";
        }

        $buttons .= "</div>";

        $buttons .= "<div class='rich-editor-toolbar-right'>";

        if ($showPreview || $allowSource) {
            $buttons .= "<div class='rich-editor-tabs' role='tablist'>";
            $buttons .= "<button type='button' class='rich-editor-tab-btn is-active' data-rich-editor-tab='visual' data-action='toggle-write' role='tab' aria-selected='true' title='{$labels['mode_visual']}' aria-label='{$labels['mode_visual']}'>
                <i class='fa-solid fa-pen-nib'></i><span>{$labels['tab_visual']}</span>
            </button>";
            if ($allowSource) {
                $buttons .= "<button type='button' class='rich-editor-tab-btn' data-rich-editor-tab='markdown' data-action='toggle-source' role='tab' aria-selected='false' title='{$labels['source_mode']}' aria-label='{$labels['source_mode']}'>
                    <i class='fa-brands fa-markdown'></i><span>{$labels['tab_markdown']}</span>
                </button>";
            }
            if ($showPreview) {
                $buttons .= "<button type='button' class='rich-editor-tab-btn' data-rich-editor-tab='preview' data-action='toggle-preview' role='tab' aria-selected='false' title='{$labels['preview']}' aria-label='{$labels['preview']}'>
                    <i class='fa-solid fa-eye'></i><span>{$labels['tab_preview']}</span>
                </button>";
            }
            $buttons .= "</div>";
        }

        $buttons .= "</div></div>";

        return $buttons;
    }

    private function resolveRoute(string $name, string $fallback): string
    {
        try {
            return (string)route($name);
        } catch (\Throwable) {
            return $fallback;
        }
    }
}
