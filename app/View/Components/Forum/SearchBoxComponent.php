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
            'title' => '',
            'placeholder' => __('components.forum.search_box'),
            'button_text' => '',
            'action_url' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'title' => 'text',
            'placeholder' => 'text',
            'button_text' => 'text',
            'action_url' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        return $this->renderView('theme.default.block.forum.search_box', [
            'placeholder' => (string)($p['placeholder'] ?: __('theme.header.search_placeholder')),
            'action_url' => (string)($p['action_url'] ?: route('search.results')),
            'label' => !empty($p['title']) ? (string)$p['title'] : (string)__('theme.search.label'),
            'button_text' => !empty($p['button_text']) ? (string)$p['button_text'] : (string)__('theme.search.button'),
            'clear_text' => (string)__('theme.search.clear'),
            'error_empty' => (string)__('theme.search.validation_empty'),
            'input_id' => 'search-input-' . uniqid('', false),
            'cur_query' => isset($_GET['q']) ? (string)$_GET['q'] : '',
        ]);
    }
}
