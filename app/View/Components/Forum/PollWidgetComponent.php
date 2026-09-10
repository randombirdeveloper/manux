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
            'poll_id' => 0,
            'question' => '',
            'options' => [],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'poll_id' => 'number',
            'question' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $question = trim($this->sanitize((string)($p['question'] ?? '')));
        $options = is_array($p['options'] ?? null) ? $p['options'] : [];
        $pollId = (int)($p['poll_id'] ?? 0);

        if ($question === '') {
            return '';
        }

        if (empty($options)) {
            $options = ['Option 1', 'Option 2'];
        }

        $html = "<div class='poll-card card p-5 mb-6'>
            <div class='poll-card__header flex items-center gap-2.5 mb-4'>
                <div class='poll-card__icon w-7 h-7 rounded-lg bg-brand-subtle flex items-center justify-center text-primary text-xs'>
                    <i class='fa-solid fa-chart-simple'></i>
                </div>
                <h4 class='poll-card__title text-base font-bold text-main m-0'>{$question}</h4>
            </div>
            <form class='poll-card__options flex flex-col gap-2.5'>";

        foreach ($options as $idx => $opt) {
            $optId = is_array($opt) ? ($opt['id'] ?? ($idx + 1)) : ($idx + 1);
            $optText = $this->sanitize(is_string($opt) ? $opt : (string)($opt['text'] ?? ($opt->text ?? '')));
            if ($optText === '') {
                continue;
            }
            $inputName = "poll_option_{$pollId}";
            $html .= "<label class='poll-option-item group flex items-center gap-3 p-3 rounded-xl border border-subtle bg-subtle hover:bg-hover transition-all cursor-pointer'>
                <input type='radio' name='{$inputName}' value='{$optId}' class='form-radio text-primary focus:ring-primary h-4 w-4' />
                <span class='poll-option-item__text text-sm text-muted group-hover:text-main transition-colors font-medium'>{$optText}</span>
            </label>";
        }

        $html .= "</form></div>";
        return $html;
    }
}
