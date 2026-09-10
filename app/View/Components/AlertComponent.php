<?php

declare(strict_types=1);

namespace App\View\Components;

class AlertComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'alert';
    }

    public function getCategory(): string
    {
        return 'content';
    }

    public function getIcon(): string
    {
        return 'alert-circle';
    }

    public function getDefaultProps(): array
    {
        return [
            'type' => 'info',
            'title' => '',
            'message' => __('components.alert_default_message'),
            'icon' => '',
            'actions' => [],
            'dismissible' => false,
            'motion' => true,
            'compact' => false,
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'type' => 'select:info,success,warning,danger,neutral',
            'title' => 'text',
            'message' => 'textarea',
            'icon' => 'text',
            'dismissible' => 'boolean',
            'motion' => 'boolean',
            'compact' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $type = (string)($p['type'] ?? 'info');
        $validTypes = ['info', 'success', 'warning', 'danger', 'neutral'];
        if (!in_array($type, $validTypes, true)) {
            $type = 'info';
        }

        $iconClass = (string)($p['icon'] ?? '');
        if ($iconClass === '') {
            $iconClass = match ($type) {
                'warning' => 'fa-solid fa-lock',
                'success' => 'fa-solid fa-circle-check',
                'danger' => 'fa-solid fa-triangle-exclamation',
                'neutral' => 'fa-solid fa-shield-halved',
                default => 'fa-solid fa-circle-info',
            };
        }

        $titleText = (string)($p['title'] ?? '');
        $titleHtml = '';
        if ($titleText !== '') {
            $titleHtml = "<h4 class='status-card__title'>{$this->sanitize($titleText)}</h4>";
        }

        $messageRaw = (string)($p['message'] ?? '');
        $messageHtml = "<div class='status-card__message'>{$this->sanitize($messageRaw)}</div>";

        $actions = $p['actions'] ?? [];
        $actionsHtml = '';
        if (is_array($actions) && !empty($actions)) {
            $renderedActions = [];
            foreach ($actions as $action) {
                if (is_string($action)) {
                    $renderedActions[] = $action;
                    continue;
                }
                if (is_array($action)) {
                    $label = $this->sanitize((string)($action['label'] ?? ''));
                    $url = $this->sanitize((string)($action['url'] ?? '#'));
                    $btnClass = $this->sanitize((string)($action['class'] ?? 'btn btn--sm btn--primary'));
                    $renderedActions[] = "<a href='{$url}' class='{$btnClass}'>{$label}</a>";
                }
            }
            if (!empty($renderedActions)) {
                $actionsHtml = "<div class='status-card__actions'>" . implode('', $renderedActions) . "</div>";
            }
        } elseif (is_string($actions) && trim($actions) !== '') {
            $actionsHtml = "<div class='status-card__actions'>{$actions}</div>";
        }

        $dismissible = !empty($p['dismissible']);
        $closeHtml = '';
        if ($dismissible) {
            $closeLabel = htmlspecialchars((string)__('theme.search.clear'));
            $closeHtml = "<button type='button' class='status-card__close' aria-label='{$closeLabel}' data-dismiss='alert'><i class='fa-solid fa-xmark'></i></button>";
        }

        $isCompact = !empty($p['compact']);
        $hasMotion = !empty($p['motion']);

        $classes = [
            'card',
            'status-card',
            "status-card--{$type}",
            "badge--{$type}",
        ];
        if ($isCompact) {
            $classes[] = 'status-card--compact';
        }
        if ($hasMotion) {
            $classes[] = 'status-card--motion';
        }

        $classAttr = implode(' ', $classes);

        return "<div class='{$classAttr}' role='status'>
            <div class='status-card__icon-wrap' aria-hidden='true'>
                <i class='{$this->sanitize($iconClass)}'></i>
            </div>
            <div class='status-card__content'>
                {$titleHtml}
                {$messageHtml}
            </div>
            {$actionsHtml}
            {$closeHtml}
        </div>";
    }
}
