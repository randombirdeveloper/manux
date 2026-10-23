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

        $question = trim((string)($p['question'] ?? ''));
        $rawOptions = is_array($p['options'] ?? null) ? $p['options'] : [];
        $pollId = (int)($p['poll_id'] ?? 0);

        if ($question === '') {
            return '';
        }

        if (empty($rawOptions)) {
            $rawOptions = ['Option 1', 'Option 2'];
        }

        $options = [];
        foreach ($rawOptions as $idx => $opt) {
            $optId = is_array($opt) ? ($opt['id'] ?? ($idx + 1)) : ($idx + 1);
            $optText = is_string($opt) ? $opt : (string)($opt['text'] ?? ($opt->text ?? ''));
            if ($optText === '') {
                continue;
            }
            $options[] = [
                'id' => $optId,
                'text' => $optText,
            ];
        }

        return $this->renderView('theme.default.block.forum.poll_widget', [
            'question' => $question,
            'input_name' => "poll_option_{$pollId}",
            'options' => $options,
        ]);
    }
}
