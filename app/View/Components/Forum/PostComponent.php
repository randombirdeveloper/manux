<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\Security\XssFilter;
use App\View\Components\AbstractComponent;

class PostComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'post';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'message-circle';
    }

    public function getDefaultProps(): array
    {
        return [
            'author' => __('components.forum.author'),
            'created_at' => '',
            'content' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'author' => 'text',
            'created_at' => 'text',
            'content' => 'wysiwyg',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $author = $this->sanitize($p['author']);
        $createdAt = $this->sanitize($p['created_at']);
        $content = XssFilter::sanitize((string)$p['content']);

        return "<div class='card mb-4 flex gap--md items--start'>
            <div class='avatar avatar--lg bg-surface-hover flex items--center justify--center text-bold text-primary'>
                " . strtoupper(substr($author, 0, 1)) . "
            </div>
            <div class='flex--1'>
                <div class='flex justify--between items--center mb-2'>
                    <strong class='text-primary text-sm'>{$author}</strong>
                    <span class='text-xs text-dim'>{$createdAt}</span>
                </div>
                <div class='text-sm text-main'>{$content}</div>
            </div>
        </div>";
    }
}

