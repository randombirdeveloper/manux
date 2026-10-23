<?php

declare(strict_types=1);

namespace App\Form;

use App\Core\FileLoader;

final class CustomSelectRenderer
{
    private static int $customSelectSequence = 0;

    public function render(
        array $field,
        string $name,
        ?string $icon,
        bool $isMultiple,
        bool $isSearchable,
        string $placeholder,
        string $required
    ): string {
        $optionsJson = $this->encodeOptionsDataset($field['options'] ?? []);
        $fieldValue = $field['value'] ?? '';
        $selectedValues = [];

        if ($isMultiple && is_array($fieldValue)) {
            $selectedValues = array_map('strval', $fieldValue);
        } elseif ($isMultiple && is_string($fieldValue) && $fieldValue !== '') {
            $selectedValues = array_map('trim', explode(',', $fieldValue));
        } elseif (!$isMultiple && $fieldValue !== '') {
            $selectedValues = [(string)$fieldValue];
        }

        $encodedSelected = json_encode($selectedValues, JSON_UNESCAPED_UNICODE);
        $selectedJson = sanitize(is_string($encodedSelected) ? $encodedSelected : '[]');

        $displayParts = [];
        $displayTags = [];
        foreach (($field['options'] ?? []) as $val => $optLabel) {
            if (in_array((string)$val, $selectedValues, true)) {
                $safeLabel = sanitize($this->getCustomSelectOptionLabel($optLabel));
                $displayParts[] = $safeLabel;
                $displayTags[] = [
                    'label' => $safeLabel,
                    'val' => sanitize((string)$val),
                ];
            }
        }
        $displayText = !empty($displayParts) ? implode(', ', $displayParts) : ($placeholder ?: __('admin.common.select'));
        $hasSelection = !empty($displayParts);

        $inputName = $isMultiple ? "{$name}[]" : $name;
        $extraClass = sanitize((string)($field['class'] ?? ''));
        $safeName = preg_replace('/[^a-zA-Z0-9_-]/', '-', $name) ?: 'field';
        $selectId = 'custom-select-' . $safeName . '-' . (++self::$customSelectSequence);
        $triggerId = $selectId . '-trigger';
        $listboxId = $selectId . '-listbox';
        $accessibleLabel = sanitize((string)(($field['label'] ?? '') !== '' ? $field['label'] : (($field['placeholder'] ?? '') !== '' ? $field['placeholder'] : __('admin.common.select'))));

        $isDisabled = !empty($field['disabled']);
        $isReadonly = !empty($field['readonly']);
        $hasError = !empty($field['error']);

        $containerStateClass = ($isDisabled ? ' is-disabled' : '') . ($isReadonly ? ' is-readonly' : '') . ($hasError ? ' has-error' : '');
        $selectionStateClass = $hasSelection ? ' custom-select-trigger--selected' : '';
        $iconStateClass = $icon !== null ? ' custom-select-trigger--icon' : '';
        $disabledAttr = $isDisabled ? ' disabled' : '';
        $readonlyAttr = $isReadonly ? " aria-readonly='true'" : '';
        $errorAttr = $hasError ? " aria-invalid='true'" : '';
        $triggerStateClass = ($isDisabled ? ' is-disabled' : '') . ($isReadonly ? ' is-readonly' : '') . ($hasError ? ' custom-select-trigger--error' : '');

        $optionItems = [];
        foreach (($field['options'] ?? []) as $optionIndex => $optData) {
            $val = $optionIndex;
            $valStr = sanitize((string)$val);
            $labelStr = sanitize($this->getCustomSelectOptionLabel($optData));
            $iconName = is_array($optData) ? $this->getCustomSelectIconName($optData['icon'] ?? null) : '';
            $isSelected = in_array((string)$val, $selectedValues, true);
            $optionAttributeHtml = '';
            if ($iconName !== '') {
                $optionAttributeHtml .= " " . FormFieldRenderer::OPTION_ICON_DATA_ATTRIBUTE . "='" . sanitize($iconName) . "'";
            }
            foreach (($field['option_attributes'][$val] ?? []) as $attributeName => $attributeValue) {
                $safeAttributeName = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$attributeName);
                $safeAttributeValue = sanitize((string)$attributeValue);
                $optionAttributeHtml .= " {$safeAttributeName}='{$safeAttributeValue}'";
            }

            $optionItems[] = [
                'optionId' => $listboxId . '-option-' . substr(hash('sha256', (string)$val), 0, 8),
                'ariaSelected' => $isSelected ? 'true' : 'false',
                'selectedClass' => $isSelected ? 'custom-select-option-active' : '',
                'valStr' => $valStr,
                'labelStr' => $labelStr,
                'optionAttributeHtml' => $optionAttributeHtml,
                'iconName' => $iconName,
                'isSelected' => $isSelected,
            ];
        }

        return FileLoader::capture('theme.default.form.custom_select', [
            'selectId' => $selectId,
            'containerStateClass' => $containerStateClass,
            'extraClass' => $extraClass,
            'isMultiple' => $isMultiple,
            'isSearchable' => $isSearchable,
            'optionsJson' => $optionsJson,
            'selectedJson' => $selectedJson,
            'name' => $name,
            'selectedValues' => $selectedValues,
            'inputName' => $inputName,
            'singleVal' => !empty($selectedValues) ? sanitize($selectedValues[0]) : '',
            'triggerId' => $triggerId,
            'accessibleLabel' => $accessibleLabel,
            'listboxId' => $listboxId,
            'disabledAttr' => $disabledAttr,
            'readonlyAttr' => $readonlyAttr,
            'errorAttr' => $errorAttr,
            'selectionStateClass' => $selectionStateClass,
            'iconStateClass' => $iconStateClass,
            'triggerStateClass' => $triggerStateClass,
            'icon' => $icon,
            'hasSelection' => $hasSelection,
            'displayTags' => $displayTags,
            'displayText' => $displayText,
            'searchPlaceholder' => $isSearchable ? sanitize(__('admin.common.search')) : '',
            'clearLabel' => $isSearchable ? sanitize((string)__('admin.common.clear')) : '',
            'multipleAttribute' => $isMultiple ? " aria-multiselectable='true'" : '',
            'optionItems' => $optionItems,
            'selectedCountText' => $isMultiple ? sanitize(__('admin.common.selected', ['count' => count($selectedValues)])) : '',
            'clearAllText' => $isMultiple ? sanitize(__('admin.common.deselect_all')) : '',
        ]);
    }

    public function getCustomSelectOptionLabel(mixed $option): string
    {
        $label = is_array($option) ? (string)($option['label'] ?? '') : (string)$option;
        return $this->translateIfKey($label);
    }

    public function getCustomSelectIconName(mixed $icon): string
    {
        if (!is_string($icon)) {
            return '';
        }

        preg_match_all('/\bfa-[a-z0-9-]+\b/i', $icon, $matches);
        foreach ($matches[0] as $token) {
            $normalized = strtolower($token);
            if (!in_array($normalized, ['fa-solid', 'fa-regular', 'fa-brands'], true)) {
                return $normalized;
            }
        }

        return '';
    }

    public function translateIfKey(mixed $value): string
    {
        if (!is_string($value) || $value === '') {
            return '';
        }
        if (function_exists('__') && preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)+$/', $value) === 1) {
            return (string)__($value);
        }
        return $value;
    }

    public function encodeOptionsDataset(array $options): string
    {
        $items = [];
        foreach ($options as $val => $optData) {
            $rawLabel = is_array($optData) ? (string)($optData['label'] ?? '') : (string)$optData;
            $items[] = ['value' => (string)$val, 'label' => $this->translateIfKey($rawLabel)];
        }
        $encoded = json_encode($items, JSON_UNESCAPED_UNICODE);
        return sanitize(is_string($encoded) ? $encoded : '[]');
    }
}
