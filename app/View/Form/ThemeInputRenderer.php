<?php

declare(strict_types=1);

namespace App\View\Form;

use App\Core\Container;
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

        $textareaHtml = "<textarea name=\"{$safeName}\" rows=\"{$rows}\" class=\"{$class}\"{$id}{$placeholder}{$required}{$maxlength}{$dataAttrs}>{$val}</textarea>";

        if ($icon !== null) {
            $norm = function_exists('normalize_fa_icon') ? normalize_fa_icon($icon) : $icon;
            $lead = "<span class=\"input-icon-lead\" aria-hidden=\"true\"><i class=\"" . sanitize($norm) . "\"></i></span>";
            return "<div class=\"input-icon-wrapper has-textarea\">{$lead}{$textareaHtml}</div>";
        }

        return $textareaHtml;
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

        $optionsHtml = '';
        foreach ($options as $optValue => $optLabel) {
            $val = (string)$optValue;
            $lbl = sanitize((string)$optLabel);
            $isSelected = (string)$selected === $val ? ' selected' : '';
            $optionsHtml .= "<option value=\"" . sanitize($val) . "\"{$isSelected}>{$lbl}</option>";
        }

        $selectHtml = "<select name=\"{$safeName}\" class=\"{$class}\"{$id}{$required}{$dataAttrs}>{$optionsHtml}</select>";

        if ($icon !== null) {
            $norm = function_exists('normalize_fa_icon') ? normalize_fa_icon($icon) : $icon;
            $lead = "<span class=\"input-icon-lead\" aria-hidden=\"true\"><i class=\"" . sanitize($norm) . "\"></i></span>";
            return "<div class=\"input-icon-wrapper\">{$lead}{$selectHtml}</div>";
        }

        return $selectHtml;
    }

    public static function checkbox(string $name, bool $checked = false, array $attrs = []): string
    {
        $id = isset($attrs['id']) ? ' id="' . sanitize((string)$attrs['id']) . '"' : '';
        $isChecked = $checked ? ' checked' : '';
        $label = isset($attrs['label']) ? sanitize((string)$attrs['label']) : '';
        $safeName = sanitize($name);

        $input = "<input type=\"checkbox\" name=\"{$safeName}\" value=\"1\"{$id}{$isChecked} class=\"form-checkbox w-4 h-4 rounded border-dark-border text-brand-600 focus:ring-brand-500 bg-dark-bg transition-colors\">";

        if ($label !== '') {
            return "<label class=\"inline-flex items-center gap-2.5 cursor-pointer text-sm text-dark-text select-none\">{$input}<span>{$label}</span></label>";
        }

        return $input;
    }

    public static function group(string $label, string $fieldHtml, ?string $helpText = null, bool $required = false): string
    {
        $safeLabel = sanitize($label);
        $reqBadge = $required ? ' <span class="text-rose-500 required">*</span>' : '';
        $helpHtml = $helpText !== null ? '<p class="form-help text-[11px] text-dark-muted m-0 mt-1.5">' . sanitize($helpText) . '</p>' : '';

        return "<div class=\"thread-composer__field form-group space-y-1.5\">
            <label class=\"thread-composer__label form-label block text-xs font-bold text-dark-muted uppercase tracking-wider\">{$safeLabel}{$reqBadge}</label>
            {$fieldHtml}
            {$helpHtml}
        </div>";
    }

    public static function card(string $title, string $icon, string $contentHtml, array $attrs = []): string
    {
        $safeTitle = sanitize($title);
        $safeIcon = sanitize($icon);
        $customClass = (string)($attrs['class'] ?? '');
        $class = trim("theme-input-card bg-dark-surface border border-dark-border rounded-xl p-5 my-4 space-y-4 shadow-sm {$customClass}");

        return "<div class=\"{$class}\">
            <h4 class=\"theme-input-card__header text-sm font-bold text-white flex items-center gap-2 m-0 border-b border-dark-border/60 pb-3\">
                <span class=\"theme-input-card__title\"><i class=\"{$safeIcon} text-brand-500\"></i><span>{$safeTitle}</span></span>
            </h4>
            {$contentHtml}
        </div>";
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

        $inputHtml = "<input type=\"{$safeType}\" name=\"{$safeName}\" value=\"{$val}\" class=\"{$class}\"{$id}{$placeholder}{$required}{$pattern}{$maxlength}{$dataAttrs}>";

        if ($icon !== null) {
            $norm = function_exists('normalize_fa_icon') ? normalize_fa_icon($icon) : $icon;
            $lead = "<span class=\"input-icon-lead\" aria-hidden=\"true\"><i class=\"" . sanitize($norm) . "\"></i></span>";
            return "<div class=\"input-icon-wrapper\">{$lead}{$inputHtml}</div>";
        }

        return $inputHtml;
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
