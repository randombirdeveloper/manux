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
        $baseClasses = self::getBaseInputClasses($theme);
        $customClass = (string)($attrs['class'] ?? '');
        $class = trim("{$baseClasses} {$customClass}");
        $placeholder = isset($attrs['placeholder']) ? ' placeholder="' . htmlspecialchars((string)$attrs['placeholder'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $id = isset($attrs['id']) ? ' id="' . htmlspecialchars((string)$attrs['id'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $required = !empty($attrs['required']) ? ' required' : '';
        $val = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        return "<textarea name=\"{$safeName}\" rows=\"{$rows}\" class=\"{$class}\"{$id}{$placeholder}{$required}>{$val}</textarea>";
    }

    public static function select(string $name, array $options = [], mixed $selected = null, array $attrs = []): string
    {
        $theme = self::getActiveTheme();
        $baseClasses = self::getBaseInputClasses($theme);
        $customClass = (string)($attrs['class'] ?? '');
        $class = trim("{$baseClasses} {$customClass}");
        $id = isset($attrs['id']) ? ' id="' . htmlspecialchars((string)$attrs['id'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $required = !empty($attrs['required']) ? ' required' : '';
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        $optionsHtml = '';
        foreach ($options as $optValue => $optLabel) {
            $val = (string)$optValue;
            $lbl = htmlspecialchars((string)$optLabel, ENT_QUOTES, 'UTF-8');
            $isSelected = (string)$selected === $val ? ' selected' : '';
            $optionsHtml .= "<option value=\"" . htmlspecialchars($val, ENT_QUOTES, 'UTF-8') . "\"{$isSelected}>{$lbl}</option>";
        }

        return "<select name=\"{$safeName}\" class=\"{$class}\"{$id}{$required}>{$optionsHtml}</select>";
    }

    public static function checkbox(string $name, bool $checked = false, array $attrs = []): string
    {
        $id = isset($attrs['id']) ? ' id="' . htmlspecialchars((string)$attrs['id'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $isChecked = $checked ? ' checked' : '';
        $label = isset($attrs['label']) ? htmlspecialchars((string)$attrs['label'], ENT_QUOTES, 'UTF-8') : '';
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        $input = "<input type=\"checkbox\" name=\"{$safeName}\" value=\"1\"{$id}{$isChecked} class=\"w-4 h-4 rounded border-dark-border text-brand-600 focus:ring-brand-500 bg-dark-bg transition-colors\">";

        if ($label !== '') {
            return "<label class=\"inline-flex items-center gap-2.5 cursor-pointer text-sm text-dark-text select-none\">{$input}<span>{$label}</span></label>";
        }

        return $input;
    }

    public static function group(string $label, string $fieldHtml, ?string $helpText = null, bool $required = false): string
    {
        $safeLabel = htmlspecialchars($label, ENT_QUOTES, 'UTF-8');
        $reqBadge = $required ? ' <span class="text-rose-500">*</span>' : '';
        $helpHtml = $helpText !== null ? '<p class="text-[11px] text-dark-muted m-0 mt-1.5">' . htmlspecialchars($helpText, ENT_QUOTES, 'UTF-8') . '</p>' : '';

        return "<div class=\"space-y-1.5\">
            <label class=\"block text-xs font-bold text-dark-muted uppercase tracking-wider\">{$safeLabel}{$reqBadge}</label>
            {$fieldHtml}
            {$helpHtml}
        </div>";
    }

    public static function card(string $title, string $icon, string $contentHtml, array $attrs = []): string
    {
        $safeTitle = htmlspecialchars($title, ENT_QUOTES, 'UTF-8');
        $safeIcon = htmlspecialchars($icon, ENT_QUOTES, 'UTF-8');
        $customClass = (string)($attrs['class'] ?? '');
        $class = trim("bg-dark-surface border border-dark-border rounded-xl p-5 my-4 space-y-4 shadow-sm {$customClass}");

        return "<div class=\"{$class}\">
            <h4 class=\"text-sm font-bold text-white flex items-center gap-2 m-0 border-b border-dark-border/60 pb-3\">
                <i class=\"{$safeIcon} text-brand-500\"></i>
                <span>{$safeTitle}</span>
            </h4>
            {$contentHtml}
        </div>";
    }

    private function renderInput(string $type, string $name, mixed $value = '', array $attrs = []): string
    {
        $theme = self::getActiveTheme();
        $baseClasses = self::getBaseInputClasses($theme);
        $customClass = (string)($attrs['class'] ?? '');
        $class = trim("{$baseClasses} {$customClass}");
        $placeholder = isset($attrs['placeholder']) ? ' placeholder="' . htmlspecialchars((string)$attrs['placeholder'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $id = isset($attrs['id']) ? ' id="' . htmlspecialchars((string)$attrs['id'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $required = !empty($attrs['required']) ? ' required' : '';
        $pattern = isset($attrs['pattern']) ? ' pattern="' . htmlspecialchars((string)$attrs['pattern'], ENT_QUOTES, 'UTF-8') . '"' : '';
        $maxlength = isset($attrs['maxlength']) ? ' maxlength="' . (int)$attrs['maxlength'] . '"' : '';
        $val = htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
        $safeType = htmlspecialchars($type, ENT_QUOTES, 'UTF-8');
        $safeName = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

        return "<input type=\"{$safeType}\" name=\"{$safeName}\" value=\"{$val}\" class=\"{$class}\"{$id}{$placeholder}{$required}{$pattern}{$maxlength}>";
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
