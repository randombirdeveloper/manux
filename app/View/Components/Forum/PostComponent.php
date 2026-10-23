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
        $author = (string)$p['author'];

        return $this->renderView('theme.default.block.forum.post', [
            'author' => $author,
            'initial' => strtoupper(substr($author, 0, 1)),
            'created_at' => (string)$p['created_at'],
            'content' => XssFilter::sanitize((string)$p['content']),
        ]);
    }
}
