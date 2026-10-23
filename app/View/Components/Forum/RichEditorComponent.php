<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Infrastructure\Services\Markdown\HtmlToMarkdownConverter;
use App\View\Components\AbstractComponent;
use App\View\Theme\StyleLoader;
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
            'name' => 'content',
            'id' => '',
            'value' => '',
            'placeholder' => '',
            'rows' => 6,
            'min_height' => '220px',
            'lazy' => false,
            'allow_media' => true,
            'allow_embeds' => true,
            'allow_spoilers' => true,
            'allow_tables' => true,
            'allow_mentions' => true,
            'allow_source_mode' => true,
            'show_preview' => true,
            'draft_key' => '',
            'content_format' => 'markdown_v1',
            'preview_url' => '',
            'upload_url' => '',
            'upload_role' => '',
            'import_url' => '',
            'mention_url' => '',
            'emoji_url' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'name' => 'text',
            'editor_placeholder' => 'text',
            'rows' => 'integer',
            'min_height' => 'text',
            'lazy' => 'boolean',
            'allow_media' => 'boolean',
            'allow_embeds' => 'boolean',
            'allow_spoilers' => 'boolean',
            'allow_tables' => 'boolean',
            'show_preview' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $name = (string)($p['name'] ?? 'content');
        $id = (string)($p['id'] !== '' ? $p['id'] : 'rich-editor-' . substr(md5($name . ':' . (string)($p['min_height'] ?? '')), 0, 8));
        $rawValue = (string)($p['value'] ?? ($slots['content'] ?? ''));
        $contentFormat = (string)($p['content_format'] ?? 'markdown_v1');

        if ($contentFormat === 'legacy_auto' || (str_contains($rawValue, '<') && str_contains($rawValue, '>'))) {
            $rawValue = HtmlToMarkdownConverter::convert($rawValue);
        }

        $placeholder = (string)($p['placeholder'] !== '' ? $p['placeholder'] : __('messages.write_your_reply'));
        $minHeight = (string)($p['min_height'] ?? '220px');

        $labels = RichEditorLabelsProvider::getLabels();

        $extraHooks = '';
        if (class_exists(ThemeHookEngine::class) && ($id === 'thread-reply-editor' || $id === 'reply-editor')) {
            $rawHook = (string)ThemeHookEngine::getInstance()->renderHook('reply_editor_toolbar', [$id]);
            $extraHooks = preg_replace('/<div[^>]*class=[\'"][^\'"]*rich-editor-toolbar[^\'"]*[\'"][^>]*>([\s\S]*?)<\/div>/i', '$1', $rawHook) ?? $rawHook;
        }

        $lazy = !empty($p['lazy']);
        if (class_exists(StyleLoader::class)) {
            $loader = StyleLoader::getInstance();
            if ($lazy) {
                $loader->enqueue('rich_editor_css')
                    ->enqueue('rich_editor_lazy_js');
            } else {
                $loader->enqueue('rich_editor_css')
                    ->enqueue('rich_editor_js');
            }
        }

        $headingItems = [
            ['action' => 'format-p', 'title' => $labels['format_paragraph'], 'badge' => 'P'],
            ['action' => 'format-h1', 'title' => $labels['format_h1'], 'badge' => 'H1'],
            ['action' => 'format-h2', 'title' => $labels['format_h2'], 'badge' => 'H2'],
            ['action' => 'format-h3', 'title' => $labels['format_h3'], 'badge' => 'H3'],
            ['action' => 'format-h4', 'title' => $labels['format_h4'], 'badge' => 'H4'],
        ];

        return $this->renderView('theme.default.block.forum.rich_editor', [
            'data_rich_editor' => $lazy ? 'false' : 'true',
            'lazy' => $lazy,
            'script_url' => function_exists('theme_asset') ? theme_asset('js/rich-editor.js') : '/themes/default/assets/js/rich-editor.js',
            'style_url' => function_exists('theme_asset') ? theme_asset('css/rich-editor.css') : '/assets/css/rich-editor.css',
            'id' => $id,
            'name' => $name,
            'textarea_id' => (string)($p['textarea_id'] ?? ($id === 'thread-reply-editor' ? 'thread-reply-textarea' : $name)),
            'raw_value' => $rawValue,
            'placeholder' => $placeholder,
            'min_height' => $minHeight,
            'preview_url' => (string)($p['preview_url'] !== '' ? $p['preview_url'] : endpoint_url('api.v1.post.markdown.preview')),
            'upload_url' => (string)($p['upload_url'] !== '' ? $p['upload_url'] : endpoint_url('api.v1.attachments.store')),
            'upload_role' => (string)($p['upload_role'] ?? ''),
            'import_url' => (string)($p['import_url'] !== '' ? $p['import_url'] : endpoint_url('api.v1.attachments.import')),
            'mention_url' => (string)($p['mention_url'] !== '' ? $p['mention_url'] : endpoint_url('api.v1.users.mention_search')),
            'emoji_url' => (string)($p['emoji_url'] !== '' ? $p['emoji_url'] : endpoint_url('api.v1.emojis')),
            'labels' => $labels,
            'labels_json' => htmlspecialchars((string)json_encode($labels, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'),
            'heading_items' => $headingItems,
            'allow_media' => !empty($p['allow_media']),
            'allow_embeds' => !empty($p['allow_embeds']),
            'allow_spoilers' => !empty($p['allow_spoilers']),
            'allow_tables' => !empty($p['allow_tables']),
            'show_preview' => !empty($p['show_preview']),
            'allow_source' => !empty($p['allow_source_mode']),
            'extra_hooks' => $extraHooks,
        ]);
    }
}
