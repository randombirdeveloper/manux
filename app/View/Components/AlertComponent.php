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

    public function resolveContext(array $props = [], array $slots = []): array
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
        $messageId = trim((string)($p['messageId'] ?? $p['message_id'] ?? ''));
        $msgIdAttr = $messageId !== '' ? " id='{$this->sanitize($messageId)}'" : '';
        $messageRaw = (string)($p['message'] ?? '');
        $showMessage = ($messageRaw !== '' || $titleText === '' || $messageId !== '');
        $secondaryRaw = (string)($p['secondaryText'] ?? $p['secondary_text'] ?? '');

        $actions = $p['actions'] ?? [];
        $actionItems = [];
        $actionsRawHtml = '';
        if (is_array($actions) && !empty($actions)) {
            foreach ($actions as $action) {
                if (is_string($action)) {
                    $actionItems[] = ['raw' => $action];
                    continue;
                }
                if (is_array($action)) {
                    $actionItems[] = [
                        'label' => $this->sanitize((string)($action['label'] ?? '')),
                        'url' => $this->sanitize((string)($action['url'] ?? '#')),
                        'btnClass' => $this->sanitize((string)($action['class'] ?? 'btn btn--sm btn--primary')),
                        'icon' => !empty($action['icon']) ? $this->sanitize((string)$action['icon']) : '',
                    ];
                }
            }
        } elseif (is_string($actions) && trim($actions) !== '') {
            $actionsRawHtml = $actions;
        }

        $dismissible = !empty($p['dismissible']);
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

        return array_merge(parent::resolveContext($props, $slots), [
            'idAttr' => $idAttr,
            'classAttr' => $classAttr,
            'role' => $role,
            'extraAttrs' => $extraAttrs,
            'iconClass' => $iconClass,
            'titleText' => $titleText,
            'showMessage' => $showMessage,
            'msgIdAttr' => $msgIdAttr,
            'messageRaw' => $messageRaw,
            'secondaryRaw' => $secondaryRaw,
            'actionItems' => $actionItems,
            'actionsRawHtml' => $actionsRawHtml,
            'dismissible' => $dismissible,
            'closeLabel' => (string)__('theme.search.clear'),
        ]);
    }

    public function render(array $props = [], array $slots = []): string
    {
        return $this->renderView('theme.default.block.core.alert', $this->resolveContext($props, $slots));
    }
}
