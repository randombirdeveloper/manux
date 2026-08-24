<?php

declare(strict_types=1);

namespace App\View\Components\Form;

use App\View\Components\AbstractComponent;

class ButtonComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'form-button';
    }

    public function getCategory(): string
    {
        return 'form';
    }

    public function getIcon(): string
    {
        return 'check-square';
    }

    public function getDefaultProps(): array
    {
        return [
            'label' => __('components.form.submit_button'),
            'type' => 'submit',
            'variant' => 'primary',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'label' => 'text',
            'type' => 'select:submit,button,reset',
            'variant' => 'select:primary,secondary,ghost,danger',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $label = $this->sanitize($p['label']);
        $type = $this->sanitize($p['type']);
        $variant = $this->sanitize($p['variant']);

        return "<div class='form-group mb-4'>
            <button type='{$type}' class='btn btn--{$variant}'>{$label}</button>
        </div>";
    }
}

