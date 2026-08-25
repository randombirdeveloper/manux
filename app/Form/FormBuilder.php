<?php

declare(strict_types=1);

namespace App\Form;

class FormBuilder
{
    private string $action;
    private string $method;
    private array $fields = [];
    private array $attributes = [];
    private string $submitLabel = 'Submit Form';
    private string $submitClass = 'bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full transition-all';
    private bool $wrapForm = true;

    public function __construct(string $action = '', string $method = 'POST', array $attributes = [])
    {
        $this->action = $action;
        $this->method = strtoupper($method);
        $this->attributes = $attributes;
    }

    public static function create(string $action = '', string $method = 'POST', array $attributes = []): self
    {
        return new self($action, $method, $attributes);
    }

    public function setSubmitLabel(string $label): self
    {
        $this->submitLabel = $label;
        return $this;
    }

    public function setSubmitClass(string $class): self
    {
        $this->submitClass = $class;
        return $this;
    }

    public function setWrapForm(bool $wrap): self
    {
        $this->wrapForm = $wrap;
        return $this;
    }

    public function add(string $type, string $name, array $options = []): self
    {
        $this->fields[] = array_merge([
            'type' => $type,
            'name' => $name,
            'label' => $options['label'] ?? ucfirst($name),
            'value' => $options['value'] ?? '',
            'placeholder' => $options['placeholder'] ?? '',
            'options' => $options['options'] ?? [],
            'help' => $options['help'] ?? '',
            'required' => $options['required'] ?? false,
            'checked' => $options['checked'] ?? false,
            'rows' => $options['rows'] ?? 3,
            'class' => $options['class'] ?? '',
            'icon' => $options['icon'] ?? null,
            'id' => $options['id'] ?? null,
        ], $options);

        return $this;
    }

    public function text(string $name, array $options = []): self
    {
        return $this->add('text', $name, $options);
    }

    public function email(string $name, array $options = []): self
    {
        return $this->add('email', $name, $options);
    }

    public function password(string $name, array $options = []): self
    {
        return $this->add('password', $name, $options);
    }

    public function number(string $name, array $options = []): self
    {
        return $this->add('number', $name, $options);
    }

    public function textarea(string $name, array $options = []): self
    {
        return $this->add('textarea', $name, $options);
    }

    public function select(string $name, array $choices, array $options = []): self
    {
        $options['options'] = $choices;
        return $this->add('select', $name, $options);
    }

    public function checkbox(string $name, array $options = []): self
    {
        return $this->add('checkbox', $name, $options);
    }

    public function radio(string $name, array $choices, array $options = []): self
    {
        $options['options'] = $choices;
        return $this->add('radio', $name, $options);
    }

    public function color(string $name, array $options = []): self
    {
        return $this->add('color', $name, $options);
    }

    public function toggle(string $name, array $options = []): self
    {
        return $this->add('toggle', $name, $options);
    }

    public function file(string $name, array $options = []): self
    {
        return $this->add('file', $name, $options);
    }

    public function renderField(array $field): string
    {
        $type = $field['type'];
        $name = htmlspecialchars($field['name']);
        $label = htmlspecialchars($field['label']);
        $value = htmlspecialchars((string)($field['value'] ?? ''));
        $placeholder = htmlspecialchars((string)($field['placeholder'] ?? ''));
        $help = htmlspecialchars((string)($field['help'] ?? ''));
        $required = $field['required'] ? 'required' : '';
        $icon = !empty($field['icon']) ? htmlspecialchars((string)$field['icon']) : null;
        $idAttr = !empty($field['id']) ? "id='" . htmlspecialchars((string)$field['id']) . "'" : "";

        $basePadding = $icon !== null ? "pl-10 pr-4" : "px-4";
        $inputStyles = "w-full bg-dark-bg border border-dark-border rounded-xl {$basePadding} py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all " . htmlspecialchars((string)($field['class'] ?? ''));

        $html = "<div class='space-y-1.5'>";
        if ($type !== 'checkbox' && $type !== 'toggle') {
            $html .= "<label class='block text-xs font-bold uppercase tracking-wider text-dark-muted'>{$label}</label>";
        }

        switch ($type) {
            case 'textarea':
                $rows = (int)($field['rows'] ?? 3);
                $html .= "<textarea name='{$name}' {$idAttr} rows='{$rows}' placeholder='{$placeholder}' {$required} class='{$inputStyles}'>{$value}</textarea>";
                break;

            case 'select':
                $selectPadding = $icon !== null ? "pl-10 pr-10" : "px-4 pr-10";
                $selectStyles = "w-full bg-dark-bg border border-dark-border rounded-xl {$selectPadding} py-2.5 text-sm text-white appearance-none cursor-pointer focus:border-brand-600 outline-none transition-all " . htmlspecialchars((string)($field['class'] ?? ''));
                
                $html .= "<div class='relative flex items-center'>";
                if ($icon !== null) {
                    $html .= "<span class='absolute left-3.5 text-dark-muted text-xs pointer-events-none'><i class='fa-solid {$icon}'></i></span>";
                }
                $html .= "<select name='{$name}' {$idAttr} {$required} class='{$selectStyles}'>";
                foreach ($field['options'] as $val => $optLabel) {
                    $selected = (string)$val === (string)$field['value'] ? 'selected' : '';
                    $html .= "<option value='" . htmlspecialchars((string)$val) . "' {$selected} class='bg-dark-surface text-white'>" . htmlspecialchars((string)$optLabel) . "</option>";
                }
                $html .= "</select>";
                $html .= "<span class='absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none'><i class='fa-solid fa-chevron-down'></i></span>";
                $html .= "</div>";
                break;

            case 'color':
                $html .= "<div class='flex items-center gap-3 bg-dark-bg border border-dark-border rounded-xl p-2'>
                    <input type='color' name='{$name}' {$idAttr} value='{$value}' class='w-10 h-10 rounded-lg bg-transparent border-0 cursor-pointer'>
                    <span class='font-mono text-xs text-white'>{$value}</span>
                </div>";
                break;

            case 'checkbox':
                $checked = $field['checked'] ? 'checked' : '';
                $activeBgClass = $field['checked'] ? 'border-brand-600/50 bg-brand-600/5' : 'border-dark-border';
                $html .= "<label class='checkbox-wrapper flex items-center gap-3 p-3 rounded-xl bg-dark-bg border {$activeBgClass} hover:border-brand-600/50 cursor-pointer transition-all'>
                    <input type='checkbox' name='{$name}' {$idAttr} value='1' {$checked} class='custom-checkbox'>
                    <span class='text-xs font-semibold text-white'>{$label}</span>
                </label>";
                break;

            case 'toggle':
                $checked = $field['checked'] ? 'checked' : '';
                $html .= "<label class='flex items-center justify-between p-3 rounded-xl bg-dark-bg border border-dark-border cursor-pointer'>
                    <span class='text-xs font-semibold text-white'>{$label}</span>
                    <div class='relative inline-flex items-center cursor-pointer'>
                        <input type='checkbox' name='{$name}' {$idAttr} value='1' {$checked} class='sr-only peer'>
                        <div class=\"w-11 h-6 bg-dark-surface border border-dark-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-dark-border after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-600\"></div>
                    </div>
                </label>";
                break;

            case 'radio':
                $html .= "<div class='grid grid-cols-2 gap-3'>";
                foreach ($field['options'] as $val => $optLabel) {
                    $checked = (string)$val === (string)$field['value'] ? 'checked' : '';
                    $html .= "<label class='flex items-center gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/50 cursor-pointer transition-all'>
                        <input type='radio' name='{$name}' value='" . htmlspecialchars((string)$val) . "' {$checked} class='w-4 h-4 text-brand-600 bg-dark-surface border-dark-border focus:ring-brand-600'>
                        <span class='text-xs font-semibold text-white'>" . htmlspecialchars((string)$optLabel) . "</span>
                    </label>";
                }
                $html .= "</div>";
                break;

            default:
                if ($icon !== null) {
                    $html .= "<div class='relative flex items-center'>";
                    $html .= "<span class='absolute left-3.5 text-dark-muted text-xs pointer-events-none'><i class='fa-solid {$icon}'></i></span>";
                    $html .= "<input type='{$type}' name='{$name}' {$idAttr} value='{$value}' placeholder='{$placeholder}' {$required} class='{$inputStyles}'>";
                    $html .= "</div>";
                } else {
                    $html .= "<input type='{$type}' name='{$name}' {$idAttr} value='{$value}' placeholder='{$placeholder}' {$required} class='{$inputStyles}'>";
                }
                break;
        }

        if ($help !== '') {
            $html .= "<p class='text-[11px] text-dark-muted m-0 mt-1'>{$help}</p>";
        }

        $html .= "</div>";
        return $html;
    }

    public function renderFieldsOnly(): string
    {
        $html = "";
        foreach ($this->fields as $field) {
            $html .= $this->renderField($field);
        }
        return $html;
    }

    public function render(): string
    {
        if (!$this->wrapForm) {
            return $this->renderFieldsOnly();
        }

        $action = htmlspecialchars($this->action);
        $method = htmlspecialchars($this->method);

        $html = "<form action='{$action}' method='{$method}' class='space-y-4'>";
        $html .= $this->renderFieldsOnly();
        $html .= "<div class='flex justify-end gap-3 pt-2'>";
        $html .= "<button type='submit' class='{$this->submitClass}'>" . htmlspecialchars($this->submitLabel) . "</button>";
        $html .= "</div>";
        $html .= "</form>";

        return $html;
    }
}
