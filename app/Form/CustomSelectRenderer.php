<?php

declare(strict_types=1);

namespace App\Form;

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
        foreach (($field['options'] ?? []) as $val => $optLabel) {
            if (in_array((string)$val, $selectedValues, true)) {
                $displayParts[] = sanitize($this->getCustomSelectOptionLabel($optLabel));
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
        $html = "<div id='{$selectId}' class='custom-select-container{$containerStateClass} {$extraClass}' data-custom-select data-select-multiple='" . ($isMultiple ? 'true' : 'false') . "' data-select-searchable='" . ($isSearchable ? 'true' : 'false') . "' data-select-options='{$optionsJson}' data-select-value='{$selectedJson}' data-select-name='{$name}'>";

        if ($isMultiple) {
            foreach ($selectedValues as $sv) {
                $html .= "<input type='hidden' name='{$inputName}' value='" . sanitize($sv) . "' data-select-hidden-input>";
            }
        } else {
            $singleVal = !empty($selectedValues) ? sanitize($selectedValues[0]) : '';
            $html .= "<input type='hidden' name='{$inputName}' value='{$singleVal}' data-select-hidden-input>";
        }

        $selectionStateClass = $hasSelection ? ' custom-select-trigger--selected' : '';
        $iconStateClass = $icon !== null ? ' custom-select-trigger--icon' : '';
        $disabledAttr = $isDisabled ? ' disabled' : '';
        $readonlyAttr = $isReadonly ? " aria-readonly='true'" : '';
        $errorAttr = $hasError ? " aria-invalid='true'" : '';
        $triggerStateClass = ($isDisabled ? ' is-disabled' : '') . ($isReadonly ? ' is-readonly' : '') . ($hasError ? ' custom-select-trigger--error' : '');

        $html .= "<button type='button' id='{$triggerId}' role='combobox' aria-label='{$accessibleLabel}' aria-haspopup='listbox' aria-expanded='false' aria-controls='{$listboxId}'{$disabledAttr}{$readonlyAttr}{$errorAttr} class='custom-select-trigger appearance-none{$selectionStateClass}{$iconStateClass}{$triggerStateClass}' data-select-trigger>";

        if ($icon !== null) {
            $html .= "<span class='custom-select-trigger__icon' aria-hidden='true'><i class='fa-solid {$icon}'></i></span>";
        }

        if ($isMultiple && $hasSelection) {
            $html .= "<span class='custom-select-display custom-select-display--multiple' data-select-display>";
            foreach ($displayParts as $idx => $dp) {
                $sv = $selectedValues[$idx] ?? '';
                $html .= "<span class='custom-select-tag'>{$dp}<span class='custom-select-tag-remove' data-tag-remove='" . sanitize($sv) . "'><i class='fa-solid fa-xmark'></i></span></span>";
            }
            $html .= "</span>";
        } else {
            $html .= "<span class='custom-select-display' data-select-display>{$displayText}</span>";
        }

        $html .= "<span class='custom-select-chevron' aria-hidden='true'><i class='fa-solid fa-chevron-down'></i></span>";
        $html .= "</button>";

        $html .= "<div class='custom-select-dropdown z-[99999] hidden' data-select-dropdown>";

        if ($isSearchable) {
            $searchPlaceholder = sanitize(__('admin.common.search'));
            $clearLabel = sanitize((string)__('admin.common.clear'));
            $html .= "<div class='custom-select-search-wrap'>";
            $html .= "<div class='custom-select-search-wrap__inner'>";
            $html .= "<span class='custom-select-search-wrap__icon' aria-hidden='true'><i class='fa-solid fa-magnifying-glass'></i></span>";
            $html .= "<input type='text' aria-label='{$searchPlaceholder}' aria-controls='{$listboxId}' class='custom-select-search' placeholder='{$searchPlaceholder}' data-select-search autocomplete='off'>";
            $html .= "<button type='button' class='custom-select-search-clear hidden' data-select-search-clear aria-label='{$clearLabel}' tabindex='-1'><i class='fa-solid fa-xmark'></i></button>";
            $html .= "</div>";
            $html .= "</div>";
        }

        $multipleAttribute = $isMultiple ? " aria-multiselectable='true'" : '';
        $html .= "<ul id='{$listboxId}' role='listbox'{$multipleAttribute} aria-labelledby='{$triggerId}' class='custom-select-options' data-select-options-list>";
        foreach (($field['options'] ?? []) as $optionIndex => $optData) {
            $val = $optionIndex;
            $valStr = sanitize((string)$val);
            $labelStr = sanitize($this->getCustomSelectOptionLabel($optData));
            $iconName = is_array($optData) ? $this->getCustomSelectIconName($optData['icon'] ?? null) : '';
            $isSelected = in_array((string)$val, $selectedValues, true);
            $selectedClass = $isSelected ? 'custom-select-option-active' : '';
            $optionAttributeHtml = '';
            if ($iconName !== '') {
                $optionAttributeHtml .= " " . FormFieldRenderer::OPTION_ICON_DATA_ATTRIBUTE . "='" . sanitize($iconName) . "'";
            }
            foreach (($field['option_attributes'][$val] ?? []) as $attributeName => $attributeValue) {
                $safeAttributeName = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$attributeName);
                $safeAttributeValue = sanitize((string)$attributeValue);
                $optionAttributeHtml .= " {$safeAttributeName}='{$safeAttributeValue}'";
            }
            $checkMark = $isMultiple
                ? "<span class='custom-select-check " . ($isSelected ? 'is-selected' : '') . "' data-select-check><i class='fa-solid fa-check'></i></span>"
                : ($isSelected ? "<span class='custom-select-check is-selected' data-select-check><i class='fa-solid fa-check'></i></span>" : "<span class='custom-select-check' data-select-check><i class='fa-solid fa-check'></i></span>");

            $optionId = $listboxId . '-option-' . substr(hash('sha256', (string)$val), 0, 8);
            $ariaSelected = $isSelected ? 'true' : 'false';
            $html .= "<li id='{$optionId}' role='option' aria-selected='{$ariaSelected}' class='custom-select-option {$selectedClass}' data-select-option data-option-value='{$valStr}' data-option-label='{$labelStr}'{$optionAttributeHtml}>";
            $optionIcon = $iconName !== '' ? "<i class='fa-solid {$iconName}' aria-hidden='true'></i>" : '';
            $html .= "<span class='custom-select-option__label'>{$optionIcon}<span>{$labelStr}</span></span>{$checkMark}";
            $html .= "</li>";
        }
        $html .= "</ul>";

        if ($isMultiple) {
            $count = count($selectedValues);
            $selectedCountText = sanitize(__('admin.common.selected', ['count' => $count]));
            $clearAllText = sanitize(__('admin.common.deselect_all'));
            $html .= "<div class='custom-select-footer' data-select-footer>";
            $html .= "<span class='custom-select-footer__count' data-select-count>{$selectedCountText}</span>";
            $html .= "<button type='button' class='custom-select-footer__clear' data-select-clear>{$clearAllText}</button>";
            $html .= "</div>";
        }

        $html .= "</div>";
        $html .= "</div>";

        return $html;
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
