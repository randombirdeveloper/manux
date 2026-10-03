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

        $minimizedText = htmlspecialchars(__('messages.write_your_reply'), ENT_QUOTES, 'UTF-8');
        $submitText = htmlspecialchars(__('messages.submit_reply'), ENT_QUOTES, 'UTF-8');
        $expandTitle = htmlspecialchars(__('messages.expand_composer'), ENT_QUOTES, 'UTF-8');
        $minimizeTitle = htmlspecialchars(__('messages.minimize_composer'), ENT_QUOTES, 'UTF-8');
        $safeAction = htmlspecialchars($actionUrl, ENT_QUOTES, 'UTF-8');
        $safeDraft = htmlspecialchars($draftKey, ENT_QUOTES, 'UTF-8');

        $richEditor = new RichEditorComponent();
        $editorHtml = $richEditor->render([
            'name' => 'content',
            'id' => 'floating-composer-content',
            'min_height' => '140px',
            'rows' => 4,
            'draft_key' => $draftKey,
        ]);

        return <<<HTML
<div class="floating-composer-dock" data-floating-composer data-thread-id="{$threadId}" data-draft-key="{$safeDraft}">
    <div class="floating-composer-collapsed" data-composer-trigger>
        <div class="floating-composer-trigger-inner">
            <i class="fa-solid fa-feather-pointed" aria-hidden="true"></i>
            <span class="floating-composer-prompt">{$minimizedText}</span>
            <kbd class="floating-composer-shortcut">R</kbd>
        </div>
    </div>

    <div class="floating-composer-card hidden" data-composer-card>
        <div class="floating-composer-header">
            <div class="floating-composer-title">
                <i class="fa-solid fa-reply text-primary" aria-hidden="true"></i>
                <span>{$minimizedText}</span>
            </div>
            <div class="floating-composer-actions">
                <button type="button" class="floating-composer-btn" data-composer-minimize title="{$minimizeTitle}" aria-label="{$minimizeTitle}">
                    <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                </button>
            </div>
        </div>

        <form action="{$safeAction}" method="POST" class="floating-composer-form" data-composer-form>
            <input type="hidden" name="thread_id" value="{$threadId}">
            <input type="hidden" name="_csrf_token" value="" data-csrf-token>

            <div class="floating-composer-body">
                {$editorHtml}
            </div>

            <div class="floating-composer-footer">
                <div class="floating-composer-hints">
                    <span class="text-xs text-muted"><kbd class="px-1.5 py-0.5 rounded bg-surface-sunken text-2xs">Ctrl+Enter</kbd></span>
                </div>
                <div class="floating-composer-buttons">
                    <button type="button" class="btn btn-ghost btn-sm" data-composer-cancel>
                        {$minimizeTitle}
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm" data-composer-submit>
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i>
                        <span>{$submitText}</span>
                    </button>
                </div>
            </div>
        </form>
    </div>
</div>
HTML;
    }
}
