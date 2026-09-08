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

        $html = "<div class='bg-dark-surface/60 backdrop-blur-md border border-white/10 rounded-2xl p-5 shadow-xl mb-6'>
            <div class='flex items-center gap-2.5 mb-4'>
                <div class='w-7 h-7 rounded-lg bg-brand-600/10 border border-white/10 flex items-center justify-center text-brand-500 text-xs'>
                    <i class='fa-solid fa-chart-simple'></i>
                </div>
                <h4 class='text-base font-bold text-white m-0'>{$question}</h4>
            </div>
            <div class='flex flex-col gap-2.5'>";

        foreach ($options as $opt) {
            $optText = $this->sanitize(is_string($opt) ? $opt : ($opt->text ?? ''));
            $html .= "<label class='group flex items-center gap-3 p-3 rounded-xl border border-white/5 bg-white/[0.02] hover:bg-white/[0.05] hover:border-brand-500/15 transition-all cursor-pointer'>
                <input type='radio' name='poll_option' value='1' class='text-brand-600 focus:ring-brand-500 h-4 w-4 bg-dark-bg border-white/20' />
                <span class='text-sm text-dark-muted group-hover:text-white transition-colors font-medium'>{$optText}</span>
            </label>";
        }

        $html .= "</div></div>";
        return $html;
    }
}

