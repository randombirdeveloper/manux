<?php

declare(strict_types=1);

namespace App\View\Components;

class SidebarComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'sidebar';
    }

    public function getCategory(): string
    {
        return 'layout';
    }

    public function getIcon(): string
    {
        return 'sidebar';
    }

    public function getDefaultProps(): array
    {
        return [
            'region' => 'sidebar-right',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'region' => 'select:sidebar-right,sidebar-left',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $content = $slots['content'] ?? '';

        return "<aside class='sidebar card p-4 mb-4'>
            {$content}
        </aside>";
    }
}

