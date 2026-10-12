<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

final class RichEditorLabelsProvider
{
    private const LABEL_KEYS = [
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
        'heading1', 'heading2', 'heading3', 'table', 'divider',
        'heading1_desc', 'heading2_desc', 'heading3_desc', 'bullet_list_desc',
        'ordered_list_desc', 'task_list_desc', 'quote_desc', 'code_desc',
        'table_desc', 'divider_desc',
        'draft_found', 'draft_restored', 'draft_discarded', 'draft_confirm_title',
        'draft_confirm_yes', 'draft_confirm_no',
        'loading_editor', 'editor_load_error', 'use_plain_editor', 'click_to_reply',
        'login_required_to_upload', 'guest_upload_disabled',
    ];

    public static function getLabels(): array
    {
        $labels = [];
        $prefix = 'plugins.rich_editor.';
        foreach (self::LABEL_KEYS as $k) {
            $labels[$k] = sanitize((string)__($prefix . $k));
        }
        $labels['link_prompt_title'] = sanitize((string)__('threads.link_prompt_title'));
        $labels['link_prompt_placeholder'] = sanitize((string)__('threads.link_prompt_placeholder'));
        $labels['video_prompt_title'] = (string)($labels['insert_video'] ?? '');
        $labels['spoiler_prompt_title'] = (string)($labels['insert_spoiler'] ?? '');

        return $labels;
    }
}
