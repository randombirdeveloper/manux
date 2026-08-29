<?php

declare(strict_types=1);

namespace App\View\Components;

class AlertComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'alert';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'alert-circle';
    }

    public function getDefaultProps(): array
    {
        return [
            'type' => 'info',
            'title' => '',
            'message' => __('components.alert_default_message'),
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'type' => 'select:info,success,warning,danger',
            'title' => 'text',
            'message' => 'textarea',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $type = $p['type'];
        $title = !empty($p['title']) ? "<strong class='block mb-1'>{$this->sanitize($p['title'])}</strong>" : '';
        $message = $this->sanitize($p['message']);

        return "<div class='card badge--{$type} p-4 mb-4'>
            {$title}
            <span class='text-sm'>{$message}</span>
        </div>";
    }
}
