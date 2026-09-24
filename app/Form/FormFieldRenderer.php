<?php

declare(strict_types=1);

namespace App\Form;

final class FormFieldRenderer
{
    public const string OPTION_ICON_DATA_ATTRIBUTE = 'data-option-icon';

    private const array RESERVED_ATTRIBUTES = [
        'name',
        'id',
        'type',
        'value',
        'class',
    ];

    private CustomSelectRenderer $customSelectRenderer;

    public function __construct()
    {
        $this->customSelectRenderer = new CustomSelectRenderer();
    }

    public static function renderStandalone(string $type, string $name, array $options = []): string
    {
        $payload = array_merge(['type' => $type, 'name' => $name], $options);
        return (new self())->renderField($payload);
    }

    public function renderField(array $field): string
    {
        $type = (string)($field['type'] ?? 'text');
        $name = sanitize((string)($field['name'] ?? ''));
        $label = sanitize($this->translateIfKey((string)($field['label'] ?? '')));
        $value = is_array($field['value'] ?? '') ? '' : sanitize((string)($field['value'] ?? ''));
        $placeholder = sanitize($this->translateIfKey((string)($field['placeholder'] ?? '')));
        $help = sanitize($this->translateIfKey((string)($field['help'] ?? '')));
        $error = sanitize($this->translateIfKey((string)($field['error'] ?? '')));
        $isRequired = !empty($field['required']);
        $isDisabled = !empty($field['disabled']);
        $isReadonly = !empty($field['readonly']);
        $fieldId = !empty($field['id']) ? sanitize((string)$field['id']) : 'field_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $name);

        $explicitIcon = array_key_exists('icon', $field) ? $field['icon'] : null;
        $resolvedIcon = FormIconResolver::resolve($name, $type, $explicitIcon);
        $icon = $resolvedIcon !== null ? sanitize($resolvedIcon) : null;

        $safeAttributes = $this->buildSafeAttributes($field, $isRequired, $isDisabled, $isReadonly);

        $describedBy = [];
        if ($help !== '') {
            $describedBy[] = $fieldId . '_help';
        }
        if ($error !== '') {
            $describedBy[] = $fieldId . '_error';
        }
        $describedByAttr = !empty($describedBy) ? "aria-describedby='" . implode(' ', $describedBy) . "'" : '';
        $invalidAttr = $error !== '' ? "aria-invalid='true'" : '';

        $errorStateClass = $error !== '' ? ' admin-field--error is-invalid' : '';
        $disabledStateClass = $isDisabled ? ' is-disabled' : '';
        $readonlyStateClass = $isReadonly ? ' is-readonly' : '';
        $extraClass = sanitize((string)($field['class'] ?? ''));
        $controlClass = 'admin-field' . $errorStateClass . $disabledStateClass . $readonlyStateClass . ($extraClass !== '' ? ' ' . $extraClass : '');

        $hasExternalLabel = $label !== '' && $type !== 'checkbox' && $type !== 'toggle';
        $reqStar = $isRequired ? "<span class='admin-field-required' aria-hidden='true'>*</span>" : '';

        $html = "<div class='admin-field-group'>";
        if ($hasExternalLabel) {
            $html .= "<label class='admin-field-label' for='{$fieldId}'>{$label}{$reqStar}</label>";
        }

        $html .= match ($type) {
            'textarea' => $this->renderTextarea($name, $fieldId, $value, $placeholder, $controlClass, $icon, (int)($field['rows'] ?? 3), $safeAttributes, $describedByAttr, $invalidAttr),
            'select' => $this->renderSelect($field, $name, $fieldId, $placeholder, $icon, $controlClass, $isRequired, $isDisabled, $safeAttributes, $describedByAttr, $invalidAttr),
            'color' => $this->renderColor($name, $fieldId, $value, $describedByAttr, $isDisabled, $isReadonly),
            'range' => $this->renderRange($field, $name, $fieldId, $value, $describedByAttr, $isDisabled),
            'checkbox' => $this->renderCheckbox($name, $fieldId, $label, !empty($field['checked']), $reqStar, $safeAttributes, $describedByAttr, $invalidAttr),
            'toggle' => $this->renderToggle($name, $fieldId, $label, !empty($field['checked']), $reqStar, $safeAttributes, $describedByAttr, $invalidAttr),
            'radio' => $this->renderRadio($field, $name, $fieldId, $safeAttributes),
            'file' => $this->renderFile($field, $name, $fieldId, $safeAttributes, $describedByAttr, $invalidAttr),
            default => $this->renderInput($type, $name, $fieldId, $value, $placeholder, $controlClass, $icon, $safeAttributes, $describedByAttr, $invalidAttr),
        };

        if ($error !== '') {
            $html .= "<p id='{$fieldId}_error' class='admin-field-error' role='alert'>{$error}</p>";
        }
        if ($help !== '') {
            $html .= "<p id='{$fieldId}_help' class='admin-field-help'>{$help}</p>";
        }
        $html .= "</div>";

        return $html;
    }

    private function renderInput(string $type, string $name, string $id, string $value, string $placeholder, string $class, ?string $icon, string $attrs, string $desc, string $invalid): string
    {
        $placeholderAttr = $placeholder !== '' ? "placeholder='{$placeholder}'" : '';
        if ($icon !== null) {
            $iconInputClass = $class . ' admin-field--with-icon';
            return "<div class='admin-field-with-icon'><span class='admin-field-icon' aria-hidden='true'><i class='fa-solid {$icon}'></i></span><input type='{$type}' name='{$name}' id='{$id}' value='{$value}' {$placeholderAttr} {$desc} {$invalid} {$attrs} class='{$iconInputClass}'></div>";
        }
        return "<input type='{$type}' name='{$name}' id='{$id}' value='{$value}' {$placeholderAttr} {$desc} {$invalid} {$attrs} class='{$class}'>";
    }

    private function renderTextarea(string $name, string $id, string $value, string $placeholder, string $class, ?string $icon, int $rows, string $attrs, string $desc, string $invalid): string
    {
        $placeholderAttr = $placeholder !== '' ? "placeholder='{$placeholder}'" : '';
        if ($icon !== null) {
            $iconTextareaClass = $class . ' admin-field--with-icon';
            return "<div class='admin-field-with-icon has-textarea'><span class='admin-field-icon' aria-hidden='true'><i class='fa-solid {$icon}'></i></span><textarea name='{$name}' id='{$id}' rows='{$rows}' {$placeholderAttr} {$desc} {$invalid} {$attrs} class='{$iconTextareaClass}'>{$value}</textarea></div>";
        }
        return "<textarea name='{$name}' id='{$id}' rows='{$rows}' {$placeholderAttr} {$desc} {$invalid} {$attrs} class='{$class}'>{$value}</textarea>";
    }

    private function renderSelect(array $field, string $name, string $id, string $placeholder, ?string $icon, string $class, bool $isRequired, bool $isDisabled, string $attrs, string $desc, string $invalid): string
    {
        $useCustom = $field['custom'] ?? true;
        $isMultiple = !empty($field['multiple']);
        $isSearchable = !empty($field['searchable']);
        $requiredAttr = $isRequired ? 'required' : '';

        if ($useCustom) {
            return $this->customSelectRenderer->render($field, $name, $icon, $isMultiple, $isSearchable, $placeholder, $requiredAttr);
        }

        $selectClass = 'admin-select appearance-none ' . ($icon !== null ? 'admin-select--with-icon ' : '') . $class;
        $html = "<div class='admin-select-wrap'>";
        if ($icon !== null) {
            $html .= "<span class='admin-field-icon' aria-hidden='true'><i class='fa-solid {$icon}'></i></span>";
        }
        $html .= "<select name='{$name}' id='{$id}' {$requiredAttr} {$desc} {$invalid} {$attrs} class='{$selectClass}'>";
        foreach (($field['options'] ?? []) as $val => $optLabel) {
            $selected = (string)$val === (string)($field['value'] ?? '') ? 'selected' : '';
            $renderedLabel = sanitize($this->translateIfKey((string)$optLabel));
            $html .= "<option value='" . sanitize((string)$val) . "' {$selected}>{$renderedLabel}</option>";
        }
        $html .= "</select>";
        $html .= "<span class='admin-select-chevron' aria-hidden='true'><i class='fa-solid fa-chevron-down'></i></span>";
        $html .= "</div>";
        return $html;
    }

    private function renderColor(string $name, string $id, string $val, string $desc, bool $dis, bool $ro): string
    {
        $disAttr = $dis ? 'disabled' : '';
        $roAttr = $ro ? 'readonly' : '';
        return "<div class='admin-color-field'><div class='admin-color-field__value'><span>{$val}</span></div><div class='designer-color-well' data-dynamic-bg='{$val}'><input type='color' name='{$name}' id='{$id}' value='{$val}' {$desc} {$disAttr} {$roAttr} class='w-full h-full opacity-0 cursor-pointer'></div></div>";
    }

    private function renderRange(array $f, string $name, string $id, string $val, string $desc, bool $dis): string
    {
        $min = $f['min'] ?? 0;
        $max = $f['max'] ?? 100;
        $step = $f['step'] ?? 1;
        $disAttr = $dis ? 'disabled' : '';
        $extraClass = sanitize((string)($f['class'] ?? ''));
        return "<div class='admin-range-field'><div class='admin-range-field__value'><span>{$val}</span></div><input type='range' name='{$name}' id='{$id}' min='{$min}' max='{$max}' step='{$step}' value='{$val}' {$desc} {$disAttr} class='designer-range-input {$extraClass}'></div>";
    }

    private function renderCheckbox(string $name, string $id, string $label, bool $checked, string $reqStar, string $attrs, string $desc, string $invalid): string
    {
        $checkedAttr = $checked ? 'checked' : '';
        return "<label class='admin-check-row checkbox-wrapper' for='{$id}'><input type='checkbox' name='{$name}' id='{$id}' value='1' {$checkedAttr} {$desc} {$invalid} {$attrs} class='custom-checkbox'><span class='admin-check-row__label'>{$label}{$reqStar}</span></label>";
    }

    private function renderToggle(string $name, string $id, string $label, bool $checked, string $reqStar, string $attrs, string $desc, string $invalid): string
    {
        $checkedAttr = $checked ? 'checked' : '';
        return "<label class='admin-toggle-row' for='{$id}'><span class='admin-toggle-label'>{$label}{$reqStar}</span><span class='admin-toggle'><input type='checkbox' name='{$name}' id='{$id}' value='1' {$checkedAttr} {$desc} {$invalid} {$attrs} class='admin-toggle__input'><span class='admin-toggle__track' aria-hidden='true'></span></span></label>";
    }

    private function renderRadio(array $field, string $name, string $id, string $attrs): string
    {
        $html = "<div class='admin-radio-group' id='{$id}'>";
        foreach (($field['options'] ?? []) as $val => $optLabel) {
            $radioId = $id . '_' . sanitize((string)$val);
            $checked = (string)$val === (string)($field['value'] ?? '') ? 'checked' : '';
            $renderedLabel = sanitize($this->translateIfKey((string)$optLabel));
            $html .= "<label class='admin-radio-row' for='{$radioId}'><input type='radio' name='{$name}' id='{$radioId}' value='" . sanitize((string)$val) . "' {$checked} {$attrs} class='admin-radio-row__input'><span class='admin-radio-row__label'>{$renderedLabel}</span></label>";
        }
        $html .= "</div>";
        return $html;
    }

    private function renderFile(array $field, string $name, string $id, string $attrs, string $desc, string $invalid): string
    {
        $accept = !empty($field['accept']) ? sanitize((string)$field['accept']) : '';
        $acceptAttr = $accept ? "accept='{$accept}'" : '';
        $extraClass = sanitize((string)($field['class'] ?? ''));
        $uploadTitle = sanitize((string)__('admin.common.upload_browse'));
        $uploadRemove = sanitize((string)__('admin.common.delete'));
        $allFilesText = sanitize((string)__('admin.common.all_files'));
        $maxSizeText = sanitize((string)__('admin.common.max_file_size', ['size' => '5 MB']));
        $hintText = ($accept ? sanitize(str_replace(',', ', ', $accept)) : $allFilesText) . ' &middot; ' . $maxSizeText;

        return "<div class='fb-upload-zone {$extraClass}' id='zone_{$id}'><input type='file' name='{$name}' id='{$id}' {$acceptAttr} {$desc} {$invalid} {$attrs} class='fb-upload-input' tabindex='-1'><div class='fb-upload-idle'><div class='fb-upload-icon-ring'><i class='fa-solid fa-cloud-arrow-up'></i></div><p class='fb-upload-title'>{$uploadTitle}</p><p class='fb-upload-hint'>{$hintText}</p></div><div class='fb-upload-filled hidden'><div class='fb-upload-thumb-wrap'><img class='fb-upload-thumb' src='' alt=''><div class='fb-upload-file-icon hidden'><i class='fa-solid fa-file'></i></div></div><div class='fb-upload-meta'><span class='fb-upload-fname'></span><span class='fb-upload-fsize'></span></div><button type='button' class='fb-upload-remove' title='{$uploadRemove}'><i class='fa-solid fa-xmark'></i></button></div></div>";
    }

    private function buildSafeAttributes(array $field, bool $req, bool $dis, bool $ro): string
    {
        $pairs = [];
        if ($req) {
            $pairs[] = 'required';
        }
        if ($dis) {
            $pairs[] = 'disabled';
        }
        if ($ro) {
            $pairs[] = 'readonly';
        }
        foreach (['autocomplete', 'inputmode', 'pattern', 'minlength', 'maxlength', 'min', 'max', 'step', 'accept'] as $attrKey) {
            if (!empty($field[$attrKey])) {
                $pairs[] = "{$attrKey}='" . sanitize((string)$field[$attrKey]) . "'";
            }
        }
        $rawAttributes = (array)($field['attributes'] ?? []);
        foreach ($rawAttributes as $key => $val) {
            $cleanKey = strtolower(trim((string)$key));
            if (in_array($cleanKey, self::RESERVED_ATTRIBUTES, true)) {
                continue;
            }
            if (preg_match('/^[a-zA-Z0-9_\:\-]+$/', $cleanKey) !== 1) {
                continue;
            }
            if (is_bool($val)) {
                if ($val) {
                    $pairs[] = $cleanKey;
                }
            } else {
                $pairs[] = "{$cleanKey}='" . sanitize((string)$val) . "'";
            }
        }
        return implode(' ', array_unique($pairs));
    }

    private function translateIfKey(mixed $value): string
    {
        if (!is_string($value) || $value === '') {
            return '';
        }
        if (function_exists('__') && preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)+$/', $value) === 1) {
            return (string)__($value);
        }
        return $value;
    }
}
