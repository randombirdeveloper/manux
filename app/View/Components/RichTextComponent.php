<?php

declare(strict_types=1);

namespace App\View\Components;

use App\Security\XssFilter;

class RichTextComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'rich-text';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'file-text';
    }

    public function getDefaultProps(): array
    {
        $defaultText = function_exists('__') ? (string)__('builder.rich_text_default') : 'Rich text content block. Double-click to edit using custom WYSIWYG editor.';
        return [
            'content' => '<p>' . htmlspecialchars($defaultText, ENT_QUOTES, 'UTF-8') . '</p>',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'content' => 'wysiwyg',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);
        $cleanHtml = XssFilter::sanitize((string)$p['content']);

        return "<div class='rich-text-content mb-4'>
            {$cleanHtml}
        </div>";
    }
}

