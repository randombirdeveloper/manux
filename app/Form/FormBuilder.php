<?php

declare(strict_types=1);

namespace App\Form;

use App\Core\FileLoader;
use App\Form\Contracts\FormFieldInterface;

class FormBuilder
{
    private ?FormFieldRenderer $fieldRenderer = null;
    private string $action;
    private string $method;
    private array $fields = [];
    private array $attributes = [];
    private ?string $submitLabel = null;
    private string $submitClass = 'admin-btn admin-btn-primary bg-brand-600';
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
        $field = new FormField(
            $name,
            $type,
            array_key_exists('label', $options) ? (string)$options['label'] : '',
            $options['value'] ?? ''
        );
        return $this->appendField($field, $options);
    }

    public function addField(FormFieldInterface $field, array $options = []): self
    {
        return $this->appendField($field, $options);
    }

    private function appendField(FormFieldInterface $field, array $options): self
    {
        $this->fields[] = array_merge([
            'type' => $field->getType(),
            'name' => $field->getName(),
            'label' => $field->getLabel(),
            'value' => $field->getValue(),
            'placeholder' => $options['placeholder'] ?? '',
            'options' => $options['options'] ?? [],
            'help' => $options['help'] ?? '',
            'required' => $options['required'] ?? false,
            'checked' => $options['checked'] ?? false,
            'rows' => $options['rows'] ?? 3,
            'class' => $options['class'] ?? '',
            'icon' => array_key_exists('icon', $options) ? $options['icon'] : null,
            'id' => $options['id'] ?? null,
            'multiple' => $options['multiple'] ?? false,
            'searchable' => $options['searchable'] ?? true,
            'attributes' => $options['attributes'] ?? [],
        ], $options);

        return $this;
    }

    public function text(string $name, array $options = []): self
    {
        return $this->add('text', $name, $options);
    }

    public function search(string $name, array $options = []): self
    {
        return $this->add('search', $name, $options);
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

    public function tel(string $name, array $options = []): self
    {
        return $this->add('tel', $name, $options);
    }

    public function url(string $name, array $options = []): self
    {
        return $this->add('url', $name, $options);
    }

    public function date(string $name, array $options = []): self
    {
        return $this->add('date', $name, $options);
    }

    public function textarea(string $name, array $options = []): self
    {
        return $this->add('textarea', $name, $options);
    }

    public function select(string $name, array $choices, array $options = []): self
    {
        $options['options'] = $choices;
        if (!isset($options['searchable'])) {
            $options['searchable'] = true;
        }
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

    public function range(string $name, array $options = []): self
    {
        return $this->add('range', $name, $options);
    }

    public function toggle(string $name, array $options = []): self
    {
        return $this->add('toggle', $name, $options);
    }

    public function switch(string $name, array $options = []): self
    {
        return $this->toggle($name, $options);
    }

    public function file(string $name, array $options = []): self
    {
        return $this->add('file', $name, $options);
    }

    public function renderField(array $field): string
    {
        return ($this->fieldRenderer ??= new FormFieldRenderer())->renderField($field);
    }

    public function renderFieldsOnly(): string
    {
        $html = '';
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

        $action = sanitize($this->action);
        $method = sanitize($this->method);

        $hasFileField = false;
        foreach ($this->fields as $f) {
            if (($f['type'] ?? '') === 'file') {
                $hasFileField = true;
                break;
            }
        }
        $enctypeAttr = $hasFileField ? " enctype='multipart/form-data'" : '';

        $attrHtml = '';
        foreach ($this->attributes as $attrKey => $attrVal) {
            $attrHtml .= ' ' . sanitize((string)$attrKey) . "='" . sanitize((string)$attrVal) . "'";
        }

        $csrfHtml = '';
        if (strtoupper($this->method) !== 'GET' && class_exists(\App\Http\Middlewares\CsrfMiddleware::class)) {
            $csrfHtml = \App\Http\Middlewares\CsrfMiddleware::getField();
        }

        return FileLoader::capture('theme.default.form.admin_form', [
            'action' => $action,
            'method' => $method,
            'enctypeAttr' => $enctypeAttr,
            'attrHtml' => $attrHtml,
            'csrfHtml' => $csrfHtml,
            'fieldsHtml' => $this->renderFieldsOnly(),
            'submitClass' => $this->submitClass,
            'submitBtnLabel' => $this->submitLabel ?? (string)__('admin.common.submit'),
        ]);
    }
}
