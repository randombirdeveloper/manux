<?php

declare(strict_types=1);

namespace App\View\Components\Custom;

use App\View\Components\AbstractComponent;

class QuoteComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'custom-quote';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'fa-quote-left';
    }

    public function getDefaultProps(): array
    {
        return [
            'quote' => function_exists('__') ? (string)__('custom_components.quote_text') : 'The best way to predict the future is to create it.',
            'author' => function_exists('__') ? (string)__('custom_components.quote_author') : 'Peter Drucker',
            'role' => function_exists('__') ? (string)__('custom_components.quote_role') : 'Management Consultant',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'quote' => 'textarea',
            'author' => 'text',
            'role' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $quote = $this->sanitize((string)($p['quote'] ?? ''));
        $author = $this->sanitize((string)($p['author'] ?? ''));
        $role = $this->sanitize((string)($p['role'] ?? ''));

        $roleHtml = $role !== '' ? "<span class='text-xs text-text-muted'>, {$role}</span>" : '';

        return "<blockquote class='p-5 mb-4 rounded-xl border-l-4 border-primary bg-surface-elevated italic text-text shadow-sm'>"
            . "<p class='mb-2 text-sm leading-relaxed'>\"{$quote}\"</p>"
            . "<footer class='not-italic font-semibold text-xs text-primary mt-3'>— {$author}{$roleHtml}</footer>"
            . "</blockquote>";
    }
}
