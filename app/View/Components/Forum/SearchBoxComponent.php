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

        $placeholder = $this->sanitize((string)($p['placeholder'] ?: __('theme.header.search_placeholder')));
        $actionUrl = $this->sanitize((string)($p['action_url'] ?: route('search.results')));
        $label = !empty($p['title']) ? $this->sanitize((string)$p['title']) : (string)__('theme.search.label');
        $buttonText = !empty($p['button_text']) ? $this->sanitize((string)$p['button_text']) : (string)__('theme.search.button');
        $clearText = (string)__('theme.search.clear');
        $errorEmpty = (string)__('theme.search.validation_empty');
        $inputId = 'search-input-' . uniqid('', false);
        $curQuery = isset($_GET['q']) ? $this->sanitize((string)$_GET['q']) : '';

        return "<div class='forum-card search-card w-full'>
            <form action='{$actionUrl}' method='GET' class='search-card__form' data-error-empty='" . sanitize($errorEmpty) . "' novalidate role='search'>
                <label for='{$inputId}' class='search-card__label'>{$label}</label>
                <div class='search-card__controls'>
                    <div class='search-card__input-wrap'>
                        <i class='fa-solid fa-magnifying-glass search-card__icon' aria-hidden='true'></i>
                        <input type='search' id='{$inputId}' name='q' class='search-card__input' placeholder='{$placeholder}' value='{$curQuery}' autocomplete='off' />
                        <button type='button' class='search-card__clear-btn' aria-label='{$clearText}'" . ($curQuery === '' ? ' hidden' : '') . ">
                            <i class='fa-solid fa-xmark' aria-hidden='true'></i>
                        </button>
                    </div>
                    <button type='submit' class='btn btn--primary search-card__btn'>{$buttonText}</button>
                </div>
            </form>
        </div>";
    }
}
