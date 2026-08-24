<?php

declare(strict_types=1);

namespace App\View\Components\Forum;

use App\View\Components\AbstractComponent;

class PollWidgetComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'poll-widget';
    }

    public function getCategory(): string
    {
        return 'forum';
    }

    public function getIcon(): string
    {
        return 'bar-chart-2';
    }

    public function getDefaultProps(): array
    {
        return [
            'question' => __('components.forum.poll'),
            'options' => ['Option 1', 'Option 2'],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'question' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $question = $this->sanitize($p['question']);
        $options = $p['options'];

        $html = "<div class='card mb-4'>
            <h4 class='text-lg mb-3'>{$question}</h4>
            <div class='flex flex--col gap--sm'>";

        foreach ($options as $opt) {
            $optText = $this->sanitize(is_string($opt) ? $opt : ($opt->text ?? ''));
            $html .= "<label class='card card--hoverable p-3 flex items--center gap--sm cursor-pointer'>
                <input type='radio' name='poll_option' value='1' />
                <span class='text-sm'>{$optText}</span>
            </label>";
        }

        $html .= "</div></div>";
        return $html;
    }
}

