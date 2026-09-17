<?php

declare(strict_types=1);

namespace App\Form;

final class FormFieldRenderer
{
    public const string OPTION_ICON_DATA_ATTRIBUTE = 'data-option-icon';

    private CustomSelectRenderer $customSelectRenderer;

    public function __construct()
    {
        $this->customSelectRenderer = new CustomSelectRenderer();
    }

    public function renderField(array $field): string
    {
        $type = $field['type'];
        $name = sanitize($field['name']);
        $label = sanitize($this->translateIfKey((string)($field['label'] ?? '')));
        $value = is_array($field['value'] ?? '') ? '' : sanitize((string)($field['value'] ?? ''));
        $placeholder = sanitize($this->translateIfKey((string)($field['placeholder'] ?? '')));
        $help = sanitize($this->translateIfKey((string)($field['help'] ?? '')));
        $required = $field['required'] ? 'required' : '';
        $icon = !empty($field['icon']) ? sanitize((string)$field['icon']) : null;
        $idAttr = !empty($field['id']) ? "id='" . sanitize((string)$field['id']) . "'" : "";
        $isMultiple = !empty($field['multiple']);
        $isSearchable = !empty($field['searchable']);

        $basePadding = $icon !== null ? "pl-10 pr-4" : "px-4";
        $inputStyles = "w-full bg-dark-bg border border-white/10 hover:border-white/20 rounded-xl {$basePadding} py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all " . sanitize((string)($field['class'] ?? ''));

        $hasLabel = $label !== '' && $type !== 'checkbox' && $type !== 'toggle';
        $html = $hasLabel ? "<div class='space-y-1.5'>" : "";
        if ($hasLabel) {
            $html .= "<label class='block text-xs font-bold uppercase tracking-wider text-dark-muted'>{$label}</label>";
        }

        switch ($type) {
            case 'textarea':
                $rows = (int)($field['rows'] ?? 3);
                $html .= "<textarea name='{$name}' {$idAttr} rows='{$rows}' placeholder='{$placeholder}' {$required} class='{$inputStyles}'>{$value}</textarea>";
                break;

            case 'select':
                $useCustom = $field['custom'] ?? true;

                if ($useCustom) {
                    $html .= $this->customSelectRenderer->render($field, $name, $icon, $isMultiple, $isSearchable, $placeholder, $required);
                } else {
                    $selectPadding = $icon !== null ? "pl-10 pr-10" : "px-4 pr-10";
                    $selectStyles = "w-full bg-dark-bg border border-dark-border rounded-xl {$selectPadding} py-2.5 text-sm text-white appearance-none cursor-pointer focus:border-brand-600 outline-none transition-all " . sanitize((string)($field['class'] ?? ''));

                    $html .= "<div class='relative flex items-center'>";
                    if ($icon !== null) {
                        $html .= "<span class='absolute left-3.5 text-dark-muted text-xs pointer-events-none'><i class='fa-solid {$icon}'></i></span>";
                    }
                    $html .= "<select name='{$name}' {$idAttr} {$required} class='{$selectStyles}'>";
                    foreach ($field['options'] as $val => $optLabel) {
                        $selected = (string)$val === (string)$field['value'] ? 'selected' : '';
                        $renderedLabel = sanitize($this->translateIfKey((string)$optLabel));
                        $html .= "<option value='" . sanitize((string)$val) . "' {$selected} class='bg-dark-surface text-white'>{$renderedLabel}</option>";
                    }
                    $html .= "</select>";
                    $html .= "<span class='absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none'><i class='fa-solid fa-chevron-down'></i></span>";
                    $html .= "</div>";
                }
                break;

            case 'color':
                $html .= "<div class='p-3 bg-dark-bg border border-dark-border rounded-xl flex items-center justify-between'>
                    <div class='flex items-center gap-2'>
                        <span class='font-mono text-[11px] font-bold text-brand-400 uppercase'>{$value}</span>
                    </div>
                    <div class='designer-color-well' data-dynamic-bg='{$value}'>
                        <input type='color' name='{$name}' {$idAttr} value='{$value}' class='w-full h-full opacity-0 cursor-pointer'>
                    </div>
                </div>";
                break;

            case 'range':
                $min = $field['min'] ?? 0;
                $max = $field['max'] ?? 100;
                $step = $field['step'] ?? 1;
                $html .= "<div class='space-y-1.5'>
                    <div class='flex items-center justify-between text-xs font-semibold text-dark-muted'>
                        <span class='font-mono text-white font-bold bg-dark-surface px-2 py-0.5 rounded-md border border-dark-border text-[11px]'>{$value}</span>
                    </div>
                    <input type='range' name='{$name}' {$idAttr} min='{$min}' max='{$max}' step='{$step}' value='{$value}' class='designer-range-input " . sanitize((string)($field['class'] ?? '')) . "'>
                </div>";
                break;

            case 'checkbox':
                $checked = $field['checked'] ? 'checked' : '';
                $activeBgClass = $field['checked'] ? 'border-brand-600/50 bg-brand-600/5' : 'border-dark-border';
                $html .= "<label class='checkbox-wrapper flex items-center gap-3 p-3 rounded-xl bg-dark-bg border {$activeBgClass} hover:border-brand-600/50 cursor-pointer transition-all'>
                    <input type='checkbox' name='{$name}' {$idAttr} value='1' {$checked} class='custom-checkbox'>
                    <span class='text-xs font-semibold text-white'>{$label}</span>
                </label>";
                break;

            case 'toggle':
                $checked = $field['checked'] ? 'checked' : '';
                $html .= "<label class='flex items-center justify-between p-3 rounded-xl bg-dark-bg border border-dark-border cursor-pointer'>
                    <span class='text-xs font-semibold text-white'>{$label}</span>
                    <div class='relative inline-flex items-center cursor-pointer'>
                        <input type='checkbox' name='{$name}' {$idAttr} value='1' {$checked} class='sr-only peer'>
                        <div class=\"w-11 h-6 bg-dark-surface border border-dark-border peer-focus:outline-none rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-dark-border after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-brand-600\"></div>
                    </div>
                </label>";
                break;

            case 'radio':
                $html .= "<div class='grid grid-cols-2 gap-3'>";
                foreach ($field['options'] as $val => $optLabel) {
                    $checked = (string)$val === (string)$field['value'] ? 'checked' : '';
                    $renderedLabel = sanitize($this->translateIfKey((string)$optLabel));
                    $html .= "<label class='flex items-center gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/50 cursor-pointer transition-all'>
                        <input type='radio' name='{$name}' value='" . sanitize((string)$val) . "' {$checked} class='w-4 h-4 text-brand-600 bg-dark-surface border-dark-border focus:ring-brand-600'>
                        <span class='text-xs font-semibold text-white'>{$renderedLabel}</span>
                    </label>";
                }
                $html .= "</div>";
                break;

            case 'file':
                $accept = !empty($field['accept']) ? sanitize((string)$field['accept']) : '';
                $acceptAttr = $accept ? "accept='{$accept}'" : '';
                $fieldId = !empty($field['id']) ? sanitize((string)$field['id']) : 'file_' . $name;
                $extraClass = sanitize((string)($field['class'] ?? ''));

                $uploadTitle = sanitize((string)__('admin.common.upload_browse'));
                $uploadRemove = sanitize((string)__('admin.common.delete'));
                $allFilesText = sanitize((string)__('admin.common.all_files'));
                $maxSizeText = sanitize((string)__('admin.common.max_file_size', ['size' => '5 MB']));
                $hintText = ($accept ? sanitize(str_replace(',', ', ', $accept)) : $allFilesText) . ' &middot; ' . $maxSizeText;

                $html .= "
                <div class='fb-upload-zone {$extraClass}' id='zone_{$fieldId}'>
                    <input type='file' name='{$name}' id='{$fieldId}' {$acceptAttr} {$required} class='fb-upload-input' tabindex='-1'>
                    <div class='fb-upload-idle'>
                        <div class='fb-upload-icon-ring'>
                            <i class='fa-solid fa-cloud-arrow-up'></i>
                        </div>
                        <p class='fb-upload-title'>{$uploadTitle}</p>
                        <p class='fb-upload-hint'>{$hintText}</p>
                    </div>
                    <div class='fb-upload-filled hidden'>
                        <div class='fb-upload-thumb-wrap'>
                            <img class='fb-upload-thumb' src='' alt=''>
                            <div class='fb-upload-file-icon hidden'><i class='fa-solid fa-file'></i></div>
                        </div>
                        <div class='fb-upload-meta'>
                            <span class='fb-upload-fname'></span>
                            <span class='fb-upload-fsize'></span>
                        </div>
                        <button type='button' class='fb-upload-remove' title='{$uploadRemove}'><i class='fa-solid fa-xmark'></i></button>
                    </div>
                </div>";
                break;

            default:
                if ($icon !== null) {
                    $html .= "<div class='relative flex items-center'>";
                    $html .= "<span class='absolute left-3.5 text-dark-muted text-xs pointer-events-none'><i class='fa-solid {$icon}'></i></span>";
                    $html .= "<input type='{$type}' name='{$name}' {$idAttr} value='{$value}' placeholder='{$placeholder}' {$required} class='{$inputStyles}'>";
                    $html .= "</div>";
                } else {
                    $html .= "<input type='{$type}' name='{$name}' {$idAttr} value='{$value}' placeholder='{$placeholder}' {$required} class='{$inputStyles}'>";
                }
                break;
        }

        if ($help !== '') {
            $html .= "<p class='text-[11px] text-dark-muted m-0 mt-1'>{$help}</p>";
        }

        if ($hasLabel) {
            $html .= "</div>";
        }
        return $html;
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
