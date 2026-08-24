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
        ];
    }

    public function render(array $props = [], array $slots = []): string
    {
        $p = $this->mergeProps($props);

        $name = $this->sanitize($p['name']);
        $label = $this->sanitize($p['label']);
        $type = $this->sanitize($p['type']);
        $placeholder = $this->sanitize($p['placeholder']);
        $reqAttr = $p['required'] === 'true' ? 'required' : '';

        return "<div class='form-group mb-4'>
            <label class='form-label'>{$label}</label>
            <input type='{$type}' name='{$name}' class='input' placeholder='{$placeholder}' {$reqAttr} />
        </div>";
    }
}

