<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class CountdownComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-countdown';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-stopwatch';
    }

    public function getDefaultProps(): array
    {
        return [
            'title' => function_exists('__') ? (string)__('custom_components.countdown_title') : 'Special Event',
            'target_date' => date('Y-12-31 23:59:59'),
            'description' => function_exists('__') ? (string)__('custom_components.countdown_description') : 'Countdown until event launch.',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'target_date' => 'text',
            'description' => 'textarea',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $title = $this->sanitize((string)($p['title'] ?? ''));
        $targetDate = $this->sanitize((string)($p['target_date'] ?? ''));
        $description = $this->sanitize((string)($p['description'] ?? ''));

        return "<div class='card p-6 mb-4 rounded-xl border border-border bg-surface text-center shadow-sm' data-countdown='{$targetDate}'>"
            . "<h3 class='text-lg font-bold mb-2'>{$title}</h3>"
            . "<p class='text-sm text-text-muted mb-4'>{$description}</p>"
            . "<div class='inline-flex items-center justify-center gap-3 px-4 py-2 rounded-lg bg-surface-elevated font-mono text-primary font-bold text-base'>"
            . "<i class='fa-solid fa-clock-rotate-left mr-1'></i>"
            . "<span>{$targetDate}</span>"
            . "</div>"
            . "</div>";
    }
}
