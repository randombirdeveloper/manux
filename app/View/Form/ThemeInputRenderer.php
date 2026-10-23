<?php

declare(strict_types=1);

namespace App\View\Form;

use App\Core\Container;
use App\Core\FileLoader;
use App\View\ThemeManager;

class ThemeInputRenderer
{
    private static ?ThemeInputRenderer $instance = null;
    private static string $activeTheme = 'default';

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function setActiveTheme(string $theme): void
    {
        self::$activeTheme = $theme;
    }

    public static function getActiveTheme(): string
    {
        $container = Container::getInstance();
        if ($container->has(ThemeManager::class)) {
            $tm = $container->get(ThemeManager::class);
            if ($tm instanceof ThemeManager) {
                return $tm->getActiveTheme();
            }
        }
        return self::$activeTheme;
    }

    public static function text(string $name, mixed $value = '', array $attrs = []): string
    {
        return self::getInstance()->renderInput('text', $name, $value, $attrs);
    }

    public static function password(string $name, array $attrs = []): string
    {
        return self::getInstance()->renderInput('password', $name, '', $attrs);
    }

    public static function email(string $name, mixed $value = '', array $attrs = []): string
    {
        return self::getInstance()->renderInput('email', $name, $value, $attrs);
    }

    public static function url(string $name, mixed $value = '', array $attrs = []): string
    {
        return self::getInstance()->renderInput('url', $name, $value, $attrs);
    }

    public static function number(string $name, mixed $value = '', array $attrs = []): string
    {
        return self::getInstance()->renderInput('number', $name, $value, $attrs);
    }

    public static function textarea(string $name, mixed $value = '', int $rows = 3, array $attrs = []): string
    {
        $theme = self::getActiveTheme();
        $baseClasses = 'form-textarea form-control ' . self::getBaseInputClasses($theme);
        $customClass = (string)($attrs['class'] ?? '');
        $icon = isset($attrs['icon']) && trim((string)$attrs['icon']) !== '' ? trim((string)$attrs['icon']) : null;
        if ($icon !== null && !str_contains($customClass, 'input-with-icon')) {
            $customClass = trim("{$customClass} input-with-icon");
        }
        $class = trim("{$baseClasses} {$customClass}");
        $placeholder = isset($attrs['placeholder']) ? ' placeholder="' . sanitize((string)$attrs['placeholder']) . '"' : '';
        $id = isset($attrs['id']) ? ' id="' . sanitize((string)$attrs['id']) . '"' : '';
        $required = !empty($attrs['required']) ? ' required' : '';
        $maxlength = isset($attrs['maxlength']) ? ' maxlength="' . (int)$attrs['maxlength'] . '"' : '';
        $dataAttrs = self::renderDataAttributes($attrs);
        $val = sanitize((string)$value);
        $safeName = sanitize($name);
        $leadIcon = $icon !== null ? (function_exists('normalize_fa_icon') ? normalize_fa_icon($icon) : $icon) : '';

        return FileLoader::capture('theme.default.form.theme_input', [
            'inputMode' => 'textarea',
            'safeName' => $safeName,
            'rows' => $rows,
            'class' => $class,
            'id' => $id,
            'placeholder' => $placeholder,
            'required' => $required,
            'maxlength' => $maxlength,
            'dataAttrs' => $dataAttrs,
            'val' => $val,
            'leadIcon' => $leadIcon,
        ]);
    }

    public static function select(string $name, array $options = [], mixed $selected = null, array $attrs = []): string
    {
        $theme = self::getActiveTheme();
        $baseClasses = 'form-select form-control ' . self::getBaseInputClasses($theme);
        $customClass = (string)($attrs['class'] ?? '');
        $icon = isset($attrs['icon']) && trim((string)$attrs['icon']) !== '' ? trim((string)$attrs['icon']) : null;
        if ($icon !== null && !str_contains($customClass, 'input-with-icon')) {
            $customClass = trim("{$customClass} input-with-icon");
        }
        $class = trim("{$baseClasses} {$customClass}");
        $id = isset($attrs['id']) ? ' id="' . sanitize((string)$attrs['id']) . '"' : '';
        $required = !empty($attrs['required']) ? ' required' : '';
        $dataAttrs = self::renderDataAttributes($attrs);
        $safeName = sanitize($name);

        $optionsList = [];
        foreach ($options as $optValue => $optLabel) {
            $val = (string)$optValue;
            $optionsList[] = [
                'val' => $val,
                'label' => (string)$optLabel,
                'selected' => ((string)$selected === $val),
            ];
        }

        $leadIcon = $icon !== null ? (function_exists('normalize_fa_icon') ? normalize_fa_icon($icon) : $icon) : '';

        return FileLoader::capture('theme.default.form.theme_input', [
            'inputMode' => 'select',
            'safeName' => $safeName,
            'class' => $class,
            'id' => $id,
            'required' => $required,
            'dataAttrs' => $dataAttrs,
            'optionsList' => $optionsList,
            'leadIcon' => $leadIcon,
        ]);
    }

    public static function checkbox(string $name, bool $checked = false, array $attrs = []): string
    {
        $id = isset($attrs['id']) ? ' id="' . sanitize((string)$attrs['id']) . '"' : '';
        $isChecked = $checked ? ' checked' : '';
        $label = isset($attrs['label']) ? sanitize((string)$attrs['label']) : '';
        $safeName = sanitize($name);

        return FileLoader::capture('theme.default.form.theme_input', [
            'inputMode' => 'checkbox',
            'safeName' => $safeName,
            'id' => $id,
            'isChecked' => $isChecked,
            'label' => $label,
        ]);
    }

    public static function group(string $label, string $fieldHtml, ?string $helpText = null, bool $required = false): string
    {
        return FileLoader::capture('theme.default.form.theme_input', [
            'inputMode' => 'group',
            'safeLabel' => sanitize($label),
            'required' => $required,
            'fieldHtml' => $fieldHtml,
            'helpText' => $helpText,
        ]);
    }

    public static function card(string $title, string $icon, string $contentHtml, array $attrs = []): string
    {
        $customClass = (string)($attrs['class'] ?? '');
        $class = trim("theme-input-card bg-dark-surface border border-dark-border rounded-xl p-5 my-4 space-y-4 shadow-sm {$customClass}");

        return FileLoader::capture('theme.default.form.theme_input', [
            'inputMode' => 'card',
            'class' => $class,
            'safeTitle' => sanitize($title),
            'safeIcon' => sanitize($icon),
            'contentHtml' => $contentHtml,
        ]);
    }

    private function renderInput(string $type, string $name, mixed $value = '', array $attrs = []): string
    {
        $theme = self::getActiveTheme();
        $baseClasses = 'form-input form-control ' . self::getBaseInputClasses($theme);
        $customClass = (string)($attrs['class'] ?? '');
        $icon = isset($attrs['icon']) && trim((string)$attrs['icon']) !== '' ? trim((string)$attrs['icon']) : null;
        if ($icon !== null && !str_contains($customClass, 'input-with-icon')) {
            $customClass = trim("{$customClass} input-with-icon");
        }
        $class = trim("{$baseClasses} {$customClass}");
        $placeholder = isset($attrs['placeholder']) ? ' placeholder="' . sanitize((string)$attrs['placeholder']) . '"' : '';
        $id = isset($attrs['id']) ? ' id="' . sanitize((string)$attrs['id']) . '"' : '';
        $required = !empty($attrs['required']) ? ' required' : '';
        $pattern = isset($attrs['pattern']) ? ' pattern="' . sanitize((string)$attrs['pattern']) . '"' : '';
        $maxlength = isset($attrs['maxlength']) ? ' maxlength="' . (int)$attrs['maxlength'] . '"' : '';
        $dataAttrs = self::renderDataAttributes($attrs);
        $val = sanitize((string)$value);
        $safeType = sanitize($type);
        $safeName = sanitize($name);
        $leadIcon = $icon !== null ? (function_exists('normalize_fa_icon') ? normalize_fa_icon($icon) : $icon) : '';

        return FileLoader::capture('theme.default.form.theme_input', [
            'inputMode' => 'input',
            'safeType' => $safeType,
            'safeName' => $safeName,
            'val' => $val,
            'class' => $class,
            'id' => $id,
            'placeholder' => $placeholder,
            'required' => $required,
            'pattern' => $pattern,
            'maxlength' => $maxlength,
            'dataAttrs' => $dataAttrs,
            'leadIcon' => $leadIcon,
        ]);
    }

    private static function renderDataAttributes(array $attrs): string
    {
        $out = '';
        foreach ($attrs as $key => $val) {
            if (is_string($key) && str_starts_with($key, 'data-') && (is_scalar($val) || $val === null)) {
                $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '', $key) ?: '';
                if ($safeKey !== '') {
                    $out .= ' ' . $safeKey . '="' . sanitize((string)$val) . '"';
                }
            }
        }
        return $out;
    }

    private static function getBaseInputClasses(string $theme): string
    {
        if ($theme === 'classic') {
            return 'form-control border rounded p-2';
        }

        if ($theme === 'minimal') {
            return 'w-full bg-transparent border-b border-dark-border py-2 px-1 text-white text-sm focus:outline-none focus:border-brand-500 transition-colors';
        }

        return 'w-full bg-dark-bg border border-dark-border text-white text-sm rounded-xl px-4 py-2.5 focus:outline-none focus:border-brand-500 transition-colors';
    }
}
