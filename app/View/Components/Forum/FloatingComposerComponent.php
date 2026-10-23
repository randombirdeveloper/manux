<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class FloatingComposerComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'floating-composer';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'message-pen';
    }

    public function getDefaultProps(): array
    {
        return [
            'thread_id' => 0,
            'is_locked' => false,
            'can_reply' => true,
            'action_url' => '',
            'minimized_placeholder' => '',
            'submit_label' => '',
            'draft_key' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'thread_id' => 'integer',
            'is_locked' => 'boolean',
            'can_reply' => 'boolean',
            'action_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $threadId = (int)($p['thread_id'] ?? ($slots['thread']->id ?? 0));
        $isLocked = !empty($p['is_locked']) || !empty($slots['thread']->is_locked);
        $canReply = !empty($p['can_reply']);
        $actionUrl = (string)($p['action_url'] !== '' ? $p['action_url'] : ($slots['action_url'] ?? route('posts.store')));
        $draftKey = (string)($p['draft_key'] !== '' ? $p['draft_key'] : ('forum_floating_reply_thread_' . $threadId));

        if ($isLocked || !$canReply) {
            return '';
        }

        $richEditor = new RichEditorComponent();
        $editorHtml = $richEditor->render([
            'name' => 'content',
            'id' => 'floating-composer-content',
            'min_height' => '140px',
            'rows' => 4,
            'draft_key' => $draftKey,
        ]);

        return $this->renderView('theme.default.block.forum.floating_composer', [
            'thread_id' => $threadId,
            'draft_key' => $draftKey,
            'action_url' => $actionUrl,
            'minimized_text' => (string)__('messages.write_your_reply'),
            'submit_text' => (string)__('messages.submit_reply'),
            'minimize_title' => (string)__('messages.minimize_composer'),
            'shortcut_key' => 'R',
            'submit_shortcut' => 'Ctrl+Enter',
            'editor_html' => $editorHtml,
        ]);
    }
}
