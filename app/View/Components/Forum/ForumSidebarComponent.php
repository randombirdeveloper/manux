<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

final class ForumSidebarComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'forum-sidebar';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'table-columns';
    }

    public function getDefaultProps(): array
    {
        return [];
    }

    public function getEditableProps(): array
    {
        return [];
    }

    public function render(array $props = [], array $slots = []): string
    {
        return render_partial('sidebar', $slots);
    }
}
