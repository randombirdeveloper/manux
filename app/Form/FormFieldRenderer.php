<?php

declare(strict_types=1);

namespace App\Form;

use App\Core\FileLoader;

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

        $controlHtml = match ($type) {
            'textarea' => $this->renderTextarea($name, $fieldId, $value, $placeholder, $controlClass, $icon, (int)($field['rows'] ?? 3), $safeAttributes, $describedByAttr, $invalidAttr),
            'select' => $this->renderSelect($field, $name, $fieldId, $placeholder, $icon, $controlClass, $isRequired, $isDisabled, $safeAttributes, $describedByAttr, $invalidAttr),
            'color' => $this->renderColor($name, $fieldId, $value, $describedByAttr, $isDisabled, $isReadonly),
            'range' => $this->renderRange($field, $name, $fieldId, $value, $describedByAttr, $isDisabled),
            'checkbox' => $this->renderCheckbox($name, $fieldId, $label, $value !== '' ? $value : '1', !empty($field['checked']), $isRequired, $safeAttributes, $describedByAttr, $invalidAttr),
            'toggle' => $this->renderToggle($name, $fieldId, $label, $value !== '' ? $value : '1', !empty($field['checked']), $isRequired, $safeAttributes, $describedByAttr, $invalidAttr),
            'radio' => $this->renderRadio($field, $name, $fieldId, $safeAttributes),
            'file' => $this->renderFile($field, $name, $fieldId, $safeAttributes, $describedByAttr, $invalidAttr),
            default => $this->renderInput($type, $name, $fieldId, $value, $placeholder, $controlClass, $icon, $safeAttributes, $describedByAttr, $invalidAttr),
        };

        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'group',
            'hasExternalLabel' => $hasExternalLabel,
            'fieldId' => $fieldId,
            'label' => $label,
            'isRequired' => $isRequired,
            'controlHtml' => $controlHtml,
            'error' => $error,
            'help' => $help,
        ]);
    }

    private function renderInput(string $type, string $name, string $id, string $value, string $placeholder, string $class, ?string $icon, string $attrs, string $desc, string $invalid): string
    {
        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'input',
            'type' => $type,
            'name' => $name,
            'id' => $id,
            'value' => $value,
            'placeholderAttr' => $placeholder !== '' ? "placeholder='{$placeholder}'" : '',
            'desc' => $desc,
            'invalid' => $invalid,
            'attrs' => $attrs,
            'class' => $class,
            'icon' => $icon,
        ]);
    }

    private function renderTextarea(string $name, string $id, string $value, string $placeholder, string $class, ?string $icon, int $rows, string $attrs, string $desc, string $invalid): string
    {
        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'textarea',
            'name' => $name,
            'id' => $id,
            'value' => $value,
            'rows' => $rows,
            'placeholderAttr' => $placeholder !== '' ? "placeholder='{$placeholder}'" : '',
            'desc' => $desc,
            'invalid' => $invalid,
            'attrs' => $attrs,
            'class' => $class,
            'icon' => $icon,
        ]);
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
        $selectedVals = is_array($field['value'] ?? null) ? array_map('strval', $field['value']) : [(string)($field['value'] ?? '')];
        $optionsList = [];
        foreach (($field['options'] ?? []) as $val => $optLabel) {
            $optionsList[] = [
                'val' => sanitize((string)$val),
                'selected' => in_array((string)$val, $selectedVals, true) ? 'selected' : '',
                'label' => sanitize($this->translateIfKey((string)$optLabel)),
            ];
        }

        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'select',
            'icon' => $icon,
            'name' => $name,
            'id' => $id,
            'requiredAttr' => trim($requiredAttr . ($isMultiple ? ' multiple' : '')),
            'desc' => $desc,
            'invalid' => $invalid,
            'attrs' => $attrs,
            'selectClass' => $selectClass,
            'optionsList' => $optionsList,
        ]);
    }

    private function renderColor(string $name, string $id, string $val, string $desc, bool $dis, bool $ro): string
    {
        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'color',
            'name' => $name,
            'id' => $id,
            'val' => $val,
            'desc' => $desc,
            'disAttr' => $dis ? 'disabled' : '',
            'roAttr' => $ro ? 'readonly' : '',
        ]);
    }

    private function renderRange(array $f, string $name, string $id, string $val, string $desc, bool $dis): string
    {
        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'range',
            'name' => $name,
            'id' => $id,
            'val' => $val,
            'min' => $f['min'] ?? 0,
            'max' => $f['max'] ?? 100,
            'step' => $f['step'] ?? 1,
            'desc' => $desc,
            'disAttr' => $dis ? 'disabled' : '',
            'extraClass' => sanitize((string)($f['class'] ?? '')),
        ]);
    }

    private function renderCheckbox(string $name, string $id, string $label, string $value, bool $checked, bool $isRequired, string $attrs, string $desc, string $invalid): string
    {
        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'checkbox',
            'name' => $name,
            'id' => $id,
            'value' => $value,
            'label' => $label, 'checkedAttr' => $checked ? 'checked' : '', 'isRequired' => $isRequired,
            'attrs' => $attrs, 'desc' => $desc, 'invalid' => $invalid,
        ]);
    }

    private function renderToggle(string $name, string $id, string $label, string $value, bool $checked, bool $isRequired, string $attrs, string $desc, string $invalid): string
    {
        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'toggle', 'name' => $name, 'id' => $id, 'value' => $value, 'label' => $label,
            'checkedAttr' => $checked ? 'checked' : '', 'isRequired' => $isRequired,
            'attrs' => $attrs, 'desc' => $desc, 'invalid' => $invalid,
        ]);
    }

    private function renderRadio(array $field, string $name, string $id, string $attrs): string
    {
        $optionsList = [];
        foreach (($field['options'] ?? []) as $val => $optLabel) {
            $optionsList[] = [
                'radioId' => $id . '_' . sanitize((string)$val),
                'val' => sanitize((string)$val),
                'checked' => (string)$val === (string)($field['value'] ?? '') ? 'checked' : '',
                'label' => sanitize($this->translateIfKey((string)$optLabel)),
            ];
        }
        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'radio', 'id' => $id, 'name' => $name, 'attrs' => $attrs, 'optionsList' => $optionsList,
        ]);
    }

    private function renderFile(array $field, string $name, string $id, string $attrs, string $desc, string $invalid): string
    {
        $accept = !empty($field['accept']) ? sanitize((string)$field['accept']) : '';
        $allFilesText = sanitize((string)__('admin.common.all_files'));
        $maxSizeText = sanitize((string)__('admin.common.max_file_size', ['size' => '5 MB']));
        $hintText = ($accept ? sanitize(str_replace(',', ', ', $accept)) : $allFilesText) . ' &middot; ' . $maxSizeText;

        return FileLoader::capture('theme.default.form.admin_field', [
            'fieldPart' => 'file', 'name' => $name, 'id' => $id,
            'acceptAttr' => $accept ? "accept='{$accept}'" : '',
            'extraClass' => sanitize((string)($field['class'] ?? '')),
            'desc' => $desc, 'invalid' => $invalid, 'attrs' => $attrs,
            'uploadTitle' => sanitize((string)__('admin.common.upload_browse')),
            'uploadRemove' => sanitize((string)__('admin.common.delete')),
            'hintText' => $hintText,
        ]);
    }

    private function buildSafeAttributes(array $field, bool $req, bool $dis, bool $ro): string
    {
        $pairs = array_values(array_filter([
            $req ? 'required' : null,
            $dis ? 'disabled' : null,
            $ro ? 'readonly' : null,
        ]));
        foreach (['autocomplete', 'inputmode', 'pattern', 'minlength', 'maxlength', 'min', 'max', 'step', 'accept'] as $attrKey) {
            if (!empty($field[$attrKey])) {
                $pairs[] = "{$attrKey}='" . sanitize((string)$field[$attrKey]) . "'";
            }
        }
        foreach ((array)($field['attributes'] ?? []) as $key => $val) {
            $cleanKey = strtolower(trim((string)$key));
            if (in_array($cleanKey, self::RESERVED_ATTRIBUTES, true) || preg_match('/^[a-zA-Z0-9_\:\-]+$/', $cleanKey) !== 1) {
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
        return (function_exists('__') && preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)+$/', $value) === 1) ? (string)__($value) : $value;
    }
}
