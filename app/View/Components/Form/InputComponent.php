<?php

declare(strict_types=1);

namespace App\View\Components\Form;

use App\View\Components\AbstractComponent;

class InputComponent extends AbstractComponent
{
    public function getName(): string
    {
        return 'form-input';
    }

    public function getCategory(): string
    {
        return 'form';
    }

    public function getIcon(): string
    {
        return 'edit-3';
    }

    public function getDefaultProps(): array
    {
        return [
            'name' => 'input_field',
            'label' => __('components.form.input_label'),
            'type' => 'text',
            'placeholder' => '',
            'required' => 'false',
            'icon' => '',
        ];
    }

    public function getEditableProps(): array
    {
        return [
            'name' => 'text',
            'label' => 'text',
            'type' => 'select:text,email,password,number,date',
            'placeholder' => 'text',
            'required' => 'select:true,false',
            'icon' => 'text',
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        return render_form_input([
            'name' => (string)($p['name'] ?? 'input_field'),
            'label' => (string)($p['label'] ?? ''),
            'type' => (string)($p['type'] ?? 'text'),
            'placeholder' => (string)($p['placeholder'] ?? ''),
            'required' => ($p['required'] === 'true' || $p['required'] === true),
            'icon' => !empty($p['icon']) ? (string)$p['icon'] : null,
        ]);
    }
}

