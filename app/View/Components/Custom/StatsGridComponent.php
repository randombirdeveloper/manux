<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class StatsGridComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-stats-grid';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-chart-simple';
    }

    public function getDefaultProps(): array
    {
        return [
            'stat1_label' => function_exists('__') ? (string)__('custom_components.stat1_label') : 'Active Members',
            'stat1_value' => '12.5K',
            'stat2_label' => function_exists('__') ? (string)__('custom_components.stat2_label') : 'Topics Discussed',
            'stat2_value' => '48.2K',
            'stat3_label' => function_exists('__') ? (string)__('custom_components.stat3_label') : 'Total Messages',
            'stat3_value' => '320K',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'stat1_label' => 'text',
            'stat1_value' => 'text',
            'stat2_label' => 'text',
            'stat2_value' => 'text',
            'stat3_label' => 'text',
            'stat3_value' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $s1l = $this->sanitize((string)($p['stat1_label'] ?? ''));
        $s1v = $this->sanitize((string)($p['stat1_value'] ?? ''));
        $s2l = $this->sanitize((string)($p['stat2_label'] ?? ''));
        $s2v = $this->sanitize((string)($p['stat2_value'] ?? ''));
        $s3l = $this->sanitize((string)($p['stat3_label'] ?? ''));
        $s3v = $this->sanitize((string)($p['stat3_value'] ?? ''));

        return "<div class='grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4'>"
            . "<div class='card p-4 rounded-xl border border-border bg-surface text-center'>"
            . "<div class='text-2xl font-black text-primary font-heading mb-1'>{$s1v}</div>"
            . "<div class='text-xs text-text-muted font-medium'>{$s1l}</div>"
            . "</div>"
            . "<div class='card p-4 rounded-xl border border-border bg-surface text-center'>"
            . "<div class='text-2xl font-black text-primary font-heading mb-1'>{$s2v}</div>"
            . "<div class='text-xs text-text-muted font-medium'>{$s2l}</div>"
            . "</div>"
            . "<div class='card p-4 rounded-xl border border-border bg-surface text-center'>"
            . "<div class='text-2xl font-black text-primary font-heading mb-1'>{$s3v}</div>"
            . "<div class='text-xs text-text-muted font-medium'>{$s3l}</div>"
            . "</div>"
            . "</div>";
    }
}
