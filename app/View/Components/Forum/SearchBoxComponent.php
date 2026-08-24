<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

class SearchBoxComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'search-box';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'search';
    }

    public function getDefaultProps(): array
    {
        return [
            'placeholder' => __('components.forum.search_box'),
            'action_url' => '/search',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'placeholder' => 'text',
            'action_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $placeholder = $this->sanitize($p['placeholder']);
        $actionUrl = $this->sanitize($p['action_url']);
        $buttonText = __('components.forum.search_box');

        return "<div class='card card--glass p-4 mb-6'>
            <form action='{$actionUrl}' method='GET' class='flex gap--sm'>
                <input type='text' name='q' class='input flex--1' placeholder='{$placeholder}' required />
                <button type='submit' class='btn btn--primary'>{$buttonText}</button>
            </form>
        </div>";
    }
}

