<?php

declare(strict_types=1);

namespace Framework\Engine;

use InvalidArgumentException;

final class DeclarativeSettingsRenderer
{
    public const SUPPORTED_TYPES = [
        'boolean',
        'text',
        'textarea',
        'number',
        'select',
        'color',
    ];

    public function normalizeValues(array $settingsSchema, array $submittedValues): array
    {
        $normalized = [];

        foreach ($settingsSchema as $key => $def) {
            if (!is_array($def)) {
                continue;
            }
            $type = strtolower(trim((string)($def['type'] ?? 'text')));
            $default = $def['default'] ?? null;
            $required = !empty($def['required']);
            $hasSubmitted = array_key_exists($key, $submittedValues);
            $raw = $hasSubmitted ? $submittedValues[$key] : $default;

            if ($type === 'boolean') {
                if (is_bool($raw)) {
                    $normalized[$key] = $raw;
                } else {
                    $normalized[$key] = in_array(strtolower(trim((string)$raw)), ['1', 'true', 'yes', 'on'], true);
                }
                continue;
            }

            $strVal = is_scalar($raw) ? trim((string)$raw) : '';
            if ($required && $strVal === '') {
                throw new InvalidArgumentException("Required extension setting '{$key}' cannot be empty.");
            }

            if ($type === 'number') {
                $numVal = is_numeric($strVal) ? ($strVal + 0) : (is_numeric($default) ? ($default + 0) : 0);
                if (isset($def['min']) && is_numeric($def['min']) && $numVal < $def['min']) {
                    throw new InvalidArgumentException("Setting '{$key}' must be at least {$def['min']}.");
                }
                if (isset($def['max']) && is_numeric($def['max']) && $numVal > $def['max']) {
                    throw new InvalidArgumentException("Setting '{$key}' must not exceed {$def['max']}.");
                }
                $normalized[$key] = $numVal;
                continue;
            }

            if ($type === 'select') {
                $options = is_array($def['options'] ?? null) ? $def['options'] : [];
                $allowedKeys = array_is_list($options) ? array_map('strval', $options) : array_map('strval', array_keys($options));
                if ($strVal !== '' && !empty($allowedKeys) && !in_array($strVal, $allowedKeys, true)) {
                    throw new InvalidArgumentException("Invalid option '{$strVal}' for setting '{$key}'.");
                }
                $normalized[$key] = $strVal;
                continue;
            }

            $normalized[$key] = $strVal;
        }

        return $normalized;
    }

    public function renderFormFieldsHtml(string $extensionId, array $settingsSchema, array $currentValues = []): string
    {
        if (empty($settingsSchema)) {
            return '';
        }

        $safeExt = htmlspecialchars($extensionId, ENT_QUOTES, 'UTF-8');
        $html = "<div class='extension-settings-schema' data-extension-id='{$safeExt}'>";

        foreach ($settingsSchema as $key => $def) {
            if (!is_array($def)) {
                continue;
            }
            $safeKey = htmlspecialchars((string)$key, ENT_QUOTES, 'UTF-8');
            $type = strtolower(trim((string)($def['type'] ?? 'text')));
            $label = htmlspecialchars((string)($def['label'] ?? $key), ENT_QUOTES, 'UTF-8');
            $desc = htmlspecialchars((string)($def['description'] ?? ''), ENT_QUOTES, 'UTF-8');
            $val = $currentValues[$key] ?? ($def['default'] ?? '');
            $fieldId = "ext_setting_{$safeExt}_{$safeKey}";

            $html .= "<div class='form-group mb-4' data-setting-key='{$safeExt}.{$safeKey}' data-setting-label='{$label}'>";
            $html .= "<label class='form-label font-semibold' for='{$fieldId}'>{$label}</label>";

            if ($type === 'boolean') {
                $checked = !empty($val) ? ' checked' : '';
                $html .= "<input type='checkbox' id='{$fieldId}' name='settings[{$safeKey}]' value='1'{$checked} class='form-checkbox'>";
            } elseif ($type === 'textarea') {
                $safeVal = htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
                $html .= "<textarea id='{$fieldId}' name='settings[{$safeKey}]' class='form-textarea'>{$safeVal}</textarea>";
            } elseif ($type === 'select') {
                $options = is_array($def['options'] ?? null) ? $def['options'] : [];
                $html .= "<select id='{$fieldId}' name='settings[{$safeKey}]' class='form-select'>";
                foreach ($options as $optKey => $optLabel) {
                    $actualVal = is_int($optKey) ? (string)$optLabel : (string)$optKey;
                    $safeOptVal = htmlspecialchars($actualVal, ENT_QUOTES, 'UTF-8');
                    $safeOptLabel = htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8');
                    $selected = ((string)$val === $actualVal) ? ' selected' : '';
                    $html .= "<option value='{$safeOptVal}'{$selected}>{$safeOptLabel}</option>";
                }
                $html .= '</select>';
            } else {
                $inputType = in_array($type, ['number', 'color'], true) ? $type : 'text';
                $safeVal = htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8');
                $html .= "<input type='{$inputType}' id='{$fieldId}' name='settings[{$safeKey}]' value='{$safeVal}' class='form-input'>";
            }

            if ($desc !== '') {
                $html .= "<p class='form-help text-xs text-muted mt-1'>{$desc}</p>";
            }
            $html .= '</div>';
        }

        $html .= '</div>';

        return $html;
    }
}
