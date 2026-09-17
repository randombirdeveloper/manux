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
        $optionsJson = $this->encodeOptionsDataset($field['options']);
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
        foreach ($field['options'] as $val => $optLabel) {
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

        $html = "<div id='{$selectId}' class='custom-select-container relative {$extraClass}' data-custom-select data-select-multiple='" . ($isMultiple ? 'true' : 'false') . "' data-select-searchable='" . ($isSearchable ? 'true' : 'false') . "' data-select-options='{$optionsJson}' data-select-value='{$selectedJson}' data-select-name='{$name}'>";

        if ($isMultiple) {
            foreach ($selectedValues as $sv) {
                $html .= "<input type='hidden' name='{$inputName}' value='" . sanitize($sv) . "' data-select-hidden-input>";
            }
        } else {
            $singleVal = !empty($selectedValues) ? sanitize($selectedValues[0]) : '';
            $html .= "<input type='hidden' name='{$inputName}' value='{$singleVal}' data-select-hidden-input>";
        }

        $triggerPadding = $icon !== null ? 'pl-10 pr-10' : 'pl-4 pr-10';
        $textColorClass = $hasSelection ? 'text-white' : 'text-dark-muted';
        $html .= "<button type='button' id='{$triggerId}' role='combobox' aria-label='{$accessibleLabel}' aria-haspopup='listbox' aria-expanded='false' aria-controls='{$listboxId}' class='custom-select-trigger appearance-none w-full bg-dark-bg border border-dark-border rounded-xl {$triggerPadding} py-2.5 text-sm {$textColorClass} text-left cursor-pointer focus:border-brand-600 outline-none transition-all flex items-center gap-2 relative' data-select-trigger>";

        if ($icon !== null) {
            $html .= "<span class='absolute left-3.5 text-dark-muted text-xs pointer-events-none'><i class='fa-solid {$icon}'></i></span>";
        }

        if ($isMultiple && $hasSelection) {
            $html .= "<span class='flex flex-wrap gap-1.5 flex-1 min-w-0' data-select-display>";
            foreach ($displayParts as $idx => $dp) {
                $sv = $selectedValues[$idx] ?? '';
                $html .= "<span class='custom-select-tag inline-flex items-center gap-1 bg-brand-600/15 border border-brand-600/40 text-brand-400 text-[11px] font-semibold px-2 py-0.5 rounded-lg'>{$dp}<span class='custom-select-tag-remove cursor-pointer hover:text-white inline-flex items-center' data-tag-remove='" . sanitize($sv) . "'><i class='fa-solid fa-xmark text-[10px] ml-0.5'></i></span></span>";
            }
            $html .= "</span>";
        } else {
            $html .= "<span class='flex-1 truncate' data-select-display>{$displayText}</span>";
        }

        $html .= "<span class='absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none transition-transform custom-select-chevron'><i class='fa-solid fa-chevron-down'></i></span>";
        $html .= "</button>";

        $html .= "<div class='custom-select-dropdown hidden absolute z-[99999] w-full mt-1.5 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/60 overflow-hidden' data-select-dropdown>";

        if ($isSearchable) {
            $searchPlaceholder = sanitize(__('admin.common.search'));
            $html .= "<div class='p-2.5 border-b border-dark-border'>";
            $html .= "<div class='relative'>";
            $html .= "<span class='absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none'><i class='fa-solid fa-magnifying-glass'></i></span>";
            $html .= "<input type='text' aria-label='{$searchPlaceholder}' aria-controls='{$listboxId}' class='w-full bg-dark-bg border border-dark-border rounded-lg pl-9 pr-3 py-2 text-xs text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all' placeholder='{$searchPlaceholder}' data-select-search autocomplete='off'>";
            $html .= "</div>";
            $html .= "</div>";
        }

        $multipleAttribute = $isMultiple ? " aria-multiselectable='true'" : '';
        $html .= "<ul id='{$listboxId}' role='listbox'{$multipleAttribute} aria-labelledby='{$triggerId}' class='custom-select-options max-h-52 overflow-y-auto py-1' data-select-options-list>";
        foreach ($field['options'] as $optionIndex => $optData) {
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
                ? "<span class='custom-select-check " . ($isSelected ? 'opacity-100' : 'opacity-0') . "' data-select-check><i class='fa-solid fa-check text-[10px] text-brand-500'></i></span>"
                : ($isSelected ? "<span class='custom-select-check' data-select-check><i class='fa-solid fa-check text-[10px] text-brand-500'></i></span>" : "<span class='custom-select-check opacity-0' data-select-check><i class='fa-solid fa-check text-[10px] text-brand-500'></i></span>");

            $optionId = $listboxId . '-option-' . substr(hash('sha256', (string)$val), 0, 8);
            $ariaSelected = $isSelected ? 'true' : 'false';
            $html .= "<li id='{$optionId}' role='option' aria-selected='{$ariaSelected}' class='custom-select-option {$selectedClass} flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors' data-select-option data-option-value='{$valStr}' data-option-label='{$labelStr}'{$optionAttributeHtml}>";
            $optionIcon = $iconName !== '' ? "<i class='fa-solid {$iconName} shrink-0' aria-hidden='true'></i>" : '';
            $html .= "<span class='flex items-center gap-2 truncate'>{$optionIcon}<span>{$labelStr}</span></span>{$checkMark}";
            $html .= "</li>";
        }
        $html .= "</ul>";

        if ($isMultiple) {
            $count = count($selectedValues);
            $selectedCountText = sanitize(__('admin.common.selected', ['count' => $count]));
            $clearAllText = sanitize(__('admin.common.deselect_all'));
            $html .= "<div class='custom-select-footer px-3.5 py-2 border-t border-dark-border flex items-center justify-between' data-select-footer>";
            $html .= "<span class='text-[11px] text-dark-muted' data-select-count>{$selectedCountText}</span>";
            $html .= "<button type='button' class='text-[11px] text-brand-500 hover:text-brand-400 font-semibold transition-colors' data-select-clear>{$clearAllText}</button>";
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
