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

        return "<div class='bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-5 shadow-xl mb-6'>
            <form action='{$actionUrl}' method='GET' class='flex gap-3'>
                <input type='text' name='q' class='flex-1 px-4 py-2.5 bg-dark-bg/80 border border-white/10 rounded-xl text-sm text-white placeholder-dark-muted focus:outline-none focus:border-brand-500 focus:ring-1 focus:ring-brand-500 transition-all' placeholder='{$placeholder}' required />
                <button type='submit' class='px-4 py-2.5 bg-brand-600 hover:bg-brand-500 text-white text-sm font-semibold rounded-xl shadow-lg shadow-brand-600/20 transition-all flex items-center justify-center shrink-0 cursor-pointer'>{$buttonText}</button>
            </form>
        </div>";
    }
}

