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
            'message' => '',
            'secondaryText' => '',
            'icon' => '',
            'actions' => [],
            'dismissible' => false,
            'motion' => true,
            'compact' => false,
            'minimal' => false,
            'id' => '',
            'messageId' => '',
            'role' => 'status',
            'attrs' => [],
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'type' => 'select:info,success,warning,danger,neutral,purple',
            'title' => 'text',
            'message' => 'textarea',
            'secondaryText' => 'text',
            'icon' => 'text',
            'dismissible' => 'boolean',
            'motion' => 'boolean',
            'compact' => 'boolean',
            'minimal' => 'boolean',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $type = (string)($props['variant'] ?? $props['type'] ?? $p['variant'] ?? $p['type'] ?? 'info');
        $variant = \App\Domain\Enums\StatusCardVariant::fromOrDefault($type);
        $type = $variant->value;

        $iconClass = (string)($p['icon'] ?? '');
        if ($iconClass === '') {
            $iconClass = match ($type) {
                'warning' => 'fa-solid fa-lock',
                'success' => 'fa-solid fa-circle-check',
                'danger' => 'fa-solid fa-triangle-exclamation',
                'neutral' => 'fa-solid fa-magnifying-glass',
                'purple' => 'fa-solid fa-users',
                default => 'fa-solid fa-circle-info',
            };
        }

        $titleText = (string)($p['title'] ?? '');
        $titleHtml = '';
        if ($titleText !== '') {
            $titleHtml = "<h4 class='status-card__title'>{$this->sanitize($titleText)}</h4>";
        }

        $messageId = trim((string)($p['messageId'] ?? $p['message_id'] ?? ''));
        $msgIdAttr = $messageId !== '' ? " id='{$this->sanitize($messageId)}'" : '';

        $messageRaw = (string)($p['message'] ?? '');
        $messageHtml = '';
        if ($messageRaw !== '' || $titleText === '' || $messageId !== '') {
            $messageHtml = "<div{$msgIdAttr} class='status-card__message'>{$this->sanitize($messageRaw)}</div>";
        }

        $secondaryRaw = (string)($p['secondaryText'] ?? $p['secondary_text'] ?? '');
        $secondaryHtml = '';
        if ($secondaryRaw !== '') {
            $secondaryHtml = "<div class='status-card__secondary'>{$this->sanitize($secondaryRaw)}</div>";
        }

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
                    $iconAttr = !empty($action['icon']) ? "<i class='{$this->sanitize((string)$action['icon'])} mr-1.5' aria-hidden='true'></i>" : '';
                    $renderedActions[] = "<a href='{$url}' class='{$btnClass}'>{$iconAttr}{$label}</a>";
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
            $closeLabel = sanitize((string)__('theme.search.clear'));
            $closeHtml = "<button type='button' class='status-card__close' aria-label='{$closeLabel}' data-dismiss='alert'><i class='fa-solid fa-xmark'></i></button>";
        }

        $isCompact = !empty($p['compact']);
        $isMinimal = !empty($p['minimal']);
        $hasMotion = !empty($p['motion']);

        $classes = [
            'card',
            'status-card',
            "status-card--{$type}",
            "badge--{$type}",
        ];
        if (!empty($p['class'])) {
            $classes[] = (string)$p['class'];
        }
        if ($isCompact) {
            $classes[] = 'status-card--compact';
        }
        if ($isMinimal) {
            $classes[] = 'status-card--minimal';
        }
        if ($hasMotion) {
            $classes[] = 'status-card--motion';
        }

        $classAttr = implode(' ', $classes);
        $cardId = trim((string)($p['id'] ?? ''));
        $idAttr = $cardId !== '' ? " id='{$this->sanitize($cardId)}'" : '';

        $attrs = is_array($p['attrs'] ?? null) ? $p['attrs'] : [];
        $role = trim((string)($attrs['role'] ?? $p['role'] ?? 'status'));
        if ($role === '') {
            $role = 'status';
        }
        unset($attrs['role']);

        $extraAttrs = '';
        foreach ($attrs as $attrKey => $attrVal) {
            $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$attrKey) ?: '';
            if ($safeKey === '') {
                continue;
            }
            if ($attrVal === true || $attrVal === '') {
                $extraAttrs .= " {$safeKey}";
            } elseif (is_scalar($attrVal)) {
                $extraAttrs .= " {$safeKey}='{$this->sanitize((string)$attrVal)}'";
            }
        }

        return "<div{$idAttr} class='{$classAttr}' role='{$this->sanitize($role)}'{$extraAttrs}>
            <div class='status-card__icon-wrap' aria-hidden='true'>
                <i class='{$this->sanitize($iconClass)}'></i>
            </div>
            <div class='status-card__content'>
                {$titleHtml}
                {$messageHtml}
                {$secondaryHtml}
            </div>
            {$actionsHtml}
            {$closeHtml}
        </div>";
    }
}

