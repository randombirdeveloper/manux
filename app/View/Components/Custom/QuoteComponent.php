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

        return $this->renderView('theme.default.block.custom.quote', [
            'quote' => $this->sanitize((string)($p['quote'] ?? '')),
            'author' => $this->sanitize((string)($p['author'] ?? '')),
            'role' => $this->sanitize((string)($p['role'] ?? '')),
        ]);
    }
}
