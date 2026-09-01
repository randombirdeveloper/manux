<?php

declare(strict_types=1);

namespace App\Form;

class FormBuilder
{
    private string $action;
    private string $method;
    private array $fields = [];
    private array $attributes = [];
    private ?string $submitLabel = null;
    private string $submitClass = 'bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-5 py-2.5 rounded-full transition-all';
    private bool $wrapForm = true;

    public function __construct(string $action = '', string $method = 'POST', array $attributes = [])
    {
        $this->action = $action;
        $this->method = strtoupper($method);
        $this->attributes = $attributes;
    }

    public static function create(string $action = '', string $method = 'POST', array $attributes = []): self
    {
        return new self($action, $method, $attributes);
    }

    public function setSubmitLabel(string $label): self
    {
        $this->submitLabel = $label;
        return $this;
    }

    public function setSubmitClass(string $class): self
    {
        $this->submitClass = $class;
        return $this;
    }

    public function setWrapForm(bool $wrap): self
    {
        $this->wrapForm = $wrap;
        return $this;
    }

    public function add(string $type, string $name, array $options = []): self
    {
        $this->fields[] = array_merge([
            'type' => $type,
            'name' => $name,
            'label' => array_key_exists('label', $options) ? (string)$options['label'] : '',
            'value' => $options['value'] ?? '',
            'placeholder' => $options['placeholder'] ?? '',
            'options' => $options['options'] ?? [],
            'help' => $options['help'] ?? '',
            'required' => $options['required'] ?? false,
            'checked' => $options['checked'] ?? false,
            'rows' => $options['rows'] ?? 3,
            'class' => $options['class'] ?? '',
            'icon' => $options['icon'] ?? null,
            'id' => $options['id'] ?? null,
            'multiple' => $options['multiple'] ?? false,
            'searchable' => $options['searchable'] ?? true,
        ], $options);

        return $this;
    }

    public function text(string $name, array $options = []): self
    {
        return $this->add('text', $name, $options);
    }

    public function email(string $name, array $options = []): self
    {
        return $this->add('email', $name, $options);
    }

    public function password(string $name, array $options = []): self
    {
        return $this->add('password', $name, $options);
    }

    public function number(string $name, array $options = []): self
    {
        return $this->add('number', $name, $options);
    }

    public function textarea(string $name, array $options = []): self
    {
        return $this->add('textarea', $name, $options);
    }

    public function select(string $name, array $choices, array $options = []): self
    {
        $options['options'] = $choices;
        if (!isset($options['searchable'])) {
            $options['searchable'] = true;
        }
        return $this->add('select', $name, $options);
    }

    public function checkbox(string $name, array $options = []): self
    {
        return $this->add('checkbox', $name, $options);
    }

    public function radio(string $name, array $choices, array $options = []): self
    {
        $options['options'] = $choices;
        return $this->add('radio', $name, $options);
    }

    public function color(string $name, array $options = []): self
    {
        return $this->add('color', $name, $options);
    }

    public function range(string $name, array $options = []): self
    {
        return $this->add('range', $name, $options);
    }

    public function toggle(string $name, array $options = []): self
    {
        return $this->add('toggle', $name, $options);
    }

    public function switch(string $name, array $options = []): self
    {
        return $this->toggle($name, $options);
    }

    public function file(string $name, array $options = []): self
    {
        return $this->add('file', $name, $options);
    }

    private function encodeOptionsDataset(array $options): string
    {
        $items = [];
        foreach ($options as $val => $optData) {
            $label = is_array($optData) ? (string)($optData['label'] ?? '') : (string)$optData;
            $items[] = ['value' => (string)$val, 'label' => $label];
        }
        $encoded = json_encode($items, JSON_UNESCAPED_UNICODE);
        return htmlspecialchars(is_string($encoded) ? $encoded : '[]', ENT_QUOTES, 'UTF-8');
    }

    public function renderField(array $field): string
    {
        $type = $field['type'];
        $name = htmlspecialchars($field['name']);
        $label = htmlspecialchars($field['label']);
        $value = is_array($field['value'] ?? '') ? '' : htmlspecialchars((string)($field['value'] ?? ''));
        $placeholder = htmlspecialchars((string)($field['placeholder'] ?? ''));
        $help = htmlspecialchars((string)($field['help'] ?? ''));
        $required = $field['required'] ? 'required' : '';
        $icon = !empty($field['icon']) ? htmlspecialchars((string)$field['icon']) : null;
        $idAttr = !empty($field['id']) ? "id='" . htmlspecialchars((string)$field['id']) . "'" : "";
        $isMultiple = !empty($field['multiple']);
        $isSearchable = !empty($field['searchable']);

        $basePadding = $icon !== null ? "pl-10 pr-4" : "px-4";
        $inputStyles = "w-full bg-dark-bg border border-white/10 hover:border-white/20 rounded-xl {$basePadding} py-2.5 text-sm text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all " . htmlspecialchars((string)($field['class'] ?? ''));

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
                    $html .= $this->renderCustomSelect($field, $name, $icon, $isMultiple, $isSearchable, $placeholder, $required);
                } else {
                    
                    $selectPadding = $icon !== null ? "pl-10 pr-10" : "px-4 pr-10";
                    $selectStyles = "w-full bg-dark-bg border border-dark-border rounded-xl {$selectPadding} py-2.5 text-sm text-white appearance-none cursor-pointer focus:border-brand-600 outline-none transition-all " . htmlspecialchars((string)($field['class'] ?? ''));

                    $html .= "<div class='relative flex items-center'>";
                    if ($icon !== null) {
                        $html .= "<span class='absolute left-3.5 text-dark-muted text-xs pointer-events-none'><i class='fa-solid {$icon}'></i></span>";
                    }
                    $html .= "<select name='{$name}' {$idAttr} {$required} class='{$selectStyles}'>";
                    foreach ($field['options'] as $val => $optLabel) {
                        $selected = (string)$val === (string)$field['value'] ? 'selected' : '';
                        $html .= "<option value='" . htmlspecialchars((string)$val) . "' {$selected} class='bg-dark-surface text-white'>" . htmlspecialchars((string)$optLabel) . "</option>";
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
                    <div class='designer-color-well' style='background-color: {$value};'>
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
                    <input type='range' name='{$name}' {$idAttr} min='{$min}' max='{$max}' step='{$step}' value='{$value}' class='designer-range-input " . htmlspecialchars((string)($field['class'] ?? '')) . "'>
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
                    $html .= "<label class='flex items-center gap-3 p-3 rounded-xl bg-dark-bg border border-dark-border hover:border-brand-600/50 cursor-pointer transition-all'>
                        <input type='radio' name='{$name}' value='" . htmlspecialchars((string)$val) . "' {$checked} class='w-4 h-4 text-brand-600 bg-dark-surface border-dark-border focus:ring-brand-600'>
                        <span class='text-xs font-semibold text-white'>" . htmlspecialchars((string)$optLabel) . "</span>
                    </label>";
                }
                $html .= "</div>";
                break;

            case 'file':
                $accept = !empty($field['accept']) ? htmlspecialchars((string)$field['accept']) : '';
                $acceptAttr = $accept ? "accept='{$accept}'" : '';
                $fieldId = !empty($field['id']) ? htmlspecialchars((string)$field['id']) : 'file_' . $name;
                $extraClass = htmlspecialchars((string)($field['class'] ?? ''));

                $html .= "
                <div class='fb-upload-zone {$extraClass}' id='zone_{$fieldId}'>
                    <input type='file' name='{$name}' id='{$fieldId}' {$acceptAttr} {$required} class='fb-upload-input' tabindex='-1'>
                    <!-- idle state -->
                    <div class='fb-upload-idle'>
                        <div class='fb-upload-icon-ring'>
                            <i class='fa-solid fa-cloud-arrow-up'></i>
                        </div>
                        <p class='fb-upload-title'>Dosya yüklemek için <span>göz atın</span> veya sürükleyin</p>
                        <p class='fb-upload-hint'>" . ($accept ? htmlspecialchars(str_replace(',', ', ', $accept)) : 'Tüm dosya türleri') . " &middot; maks. 5 MB</p>
                    </div>
                    <!-- filled state (hidden by default) -->
                    <div class='fb-upload-filled' style='display:none'>
                        <div class='fb-upload-thumb-wrap'>
                            <img class='fb-upload-thumb' src='' alt=''>
                            <div class='fb-upload-file-icon' style='display:none'><i class='fa-solid fa-file'></i></div>
                        </div>
                        <div class='fb-upload-meta'>
                            <span class='fb-upload-fname'></span>
                            <span class='fb-upload-fsize'></span>
                        </div>
                        <button type='button' class='fb-upload-remove' title='Kaldır'><i class='fa-solid fa-xmark'></i></button>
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

    private function renderCustomSelect(array $field, string $name, ?string $icon, bool $isMultiple, bool $isSearchable, string $placeholder, string $required): string
    {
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
        $selectedJson = htmlspecialchars(is_string($encodedSelected) ? $encodedSelected : '[]', ENT_QUOTES, 'UTF-8');

        $displayParts = [];
        foreach ($field['options'] as $val => $optLabel) {
            if (in_array((string)$val, $selectedValues, true)) {
                $displayParts[] = htmlspecialchars((string)$optLabel);
            }
        }
        $displayText = !empty($displayParts) ? implode(', ', $displayParts) : ($placeholder ?: __('admin.common.select'));
        $hasSelection = !empty($displayParts);

        $inputName = $isMultiple ? "{$name}[]" : $name;
        $extraClass = htmlspecialchars((string)($field['class'] ?? ''));

        $html = "<div class='custom-select-container relative {$extraClass}' data-custom-select data-select-multiple='" . ($isMultiple ? 'true' : 'false') . "' data-select-searchable='" . ($isSearchable ? 'true' : 'false') . "' data-select-options='{$optionsJson}' data-select-value='{$selectedJson}' data-select-name='{$name}'>";

        if ($isMultiple) {
            foreach ($selectedValues as $sv) {
                $html .= "<input type='hidden' name='{$inputName}' value='" . htmlspecialchars($sv) . "' data-select-hidden-input>";
            }
        } else {
            $singleVal = !empty($selectedValues) ? htmlspecialchars($selectedValues[0]) : '';
            $html .= "<input type='hidden' name='{$inputName}' value='{$singleVal}' data-select-hidden-input>";
        }

        $triggerPadding = $icon !== null ? 'pl-10 pr-10' : 'pl-4 pr-10';
        $textColorClass = $hasSelection ? 'text-white' : 'text-dark-muted';
        $html .= "<button type='button' class='custom-select-trigger appearance-none w-full bg-dark-bg border border-dark-border rounded-xl {$triggerPadding} py-2.5 text-sm {$textColorClass} text-left cursor-pointer focus:border-brand-600 outline-none transition-all flex items-center gap-2 relative' data-select-trigger>";

        if ($icon !== null) {
            $html .= "<span class='absolute left-3.5 text-dark-muted text-xs pointer-events-none'><i class='fa-solid {$icon}'></i></span>";
        }

        if ($isMultiple && $hasSelection) {
            $html .= "<span class='flex flex-wrap gap-1.5 flex-1 min-w-0' data-select-display>";
            foreach ($displayParts as $idx => $dp) {
                $sv = $selectedValues[$idx] ?? '';
                $html .= "<span class='custom-select-tag inline-flex items-center gap-1 bg-brand-600/15 border border-brand-600/40 text-brand-400 text-[11px] font-semibold px-2 py-0.5 rounded-lg'>{$dp}<span class='custom-select-tag-remove cursor-pointer hover:text-white' data-tag-remove='" . htmlspecialchars($sv) . "'>&times;</span></span>";
            }
            $html .= "</span>";
        } else {
            $html .= "<span class='flex-1 truncate' data-select-display>{$displayText}</span>";
        }

        $html .= "<span class='absolute right-3.5 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none transition-transform custom-select-chevron'><i class='fa-solid fa-chevron-down'></i></span>";
        $html .= "</button>";

        $html .= "<div class='custom-select-dropdown hidden absolute z-[99999] w-full mt-1.5 bg-dark-surface border border-dark-border rounded-xl shadow-2xl shadow-black/60 overflow-hidden' data-select-dropdown>";

        if ($isSearchable) {
            $searchPlaceholder = htmlspecialchars(__('admin.common.search'), ENT_QUOTES, 'UTF-8');
            $html .= "<div class='p-2.5 border-b border-dark-border'>";
            $html .= "<div class='relative'>";
            $html .= "<span class='absolute left-3 top-1/2 -translate-y-1/2 text-dark-muted text-xs pointer-events-none'><i class='fa-solid fa-magnifying-glass'></i></span>";
            $html .= "<input type='text' class='w-full bg-dark-bg border border-dark-border rounded-lg pl-9 pr-3 py-2 text-xs text-white placeholder:text-dark-muted focus:border-brand-600 outline-none transition-all' placeholder='{$searchPlaceholder}' data-select-search autocomplete='off'>";
            $html .= "</div>";
            $html .= "</div>";
        }

        $html .= "<ul class='custom-select-options max-h-52 overflow-y-auto py-1' data-select-options-list>";
        foreach ($field['options'] as $val => $optData) {
            $valStr = htmlspecialchars((string)$val);
            if (is_array($optData)) {
                $labelStr = htmlspecialchars((string)($optData['label'] ?? ''));
                $iconHtml = $optData['icon_html'] ?? ($optData['svg'] ?? (!empty($optData['icon']) ? "<i class='fa-solid " . htmlspecialchars((string)$optData['icon']) . " shrink-0 me-1.5'></i>" : ''));
            } else {
                $labelStr = htmlspecialchars((string)$optData);
                $iconHtml = '';
            }
            $isSelected = in_array((string)$val, $selectedValues, true);
            $selectedClass = $isSelected ? 'custom-select-option-active' : '';
            $optionAttributeHtml = '';
            if ($iconHtml !== '') {
                $optionAttributeHtml .= " data-option-icon-html='" . htmlspecialchars($iconHtml, ENT_QUOTES, 'UTF-8') . "'";
            }
            foreach (($field['option_attributes'][$val] ?? []) as $attributeName => $attributeValue) {
                $safeAttributeName = preg_replace('/[^a-zA-Z0-9_-]/', '', (string)$attributeName);
                $safeAttributeValue = htmlspecialchars((string)$attributeValue, ENT_QUOTES, 'UTF-8');
                $optionAttributeHtml .= " {$safeAttributeName}='{$safeAttributeValue}'";
            }
            $checkMark = $isMultiple
                ? "<span class='custom-select-check " . ($isSelected ? 'opacity-100' : 'opacity-0') . "' data-select-check><i class='fa-solid fa-check text-[10px] text-brand-500'></i></span>"
                : ($isSelected ? "<span class='custom-select-check' data-select-check><i class='fa-solid fa-check text-[10px] text-brand-500'></i></span>" : "<span class='custom-select-check opacity-0' data-select-check><i class='fa-solid fa-check text-[10px] text-brand-500'></i></span>");

            $html .= "<li class='custom-select-option {$selectedClass} flex items-center justify-between gap-2 px-3.5 py-2.5 text-xs text-white cursor-pointer hover:bg-dark-hover transition-colors' data-select-option data-option-value='{$valStr}' data-option-label='{$labelStr}'{$optionAttributeHtml}>";
            $html .= "<span class='flex items-center gap-2 truncate'>{$iconHtml}<span>{$labelStr}</span></span>{$checkMark}";
            $html .= "</li>";
        }
        $html .= "</ul>";

        if ($isMultiple) {
            $count = count($selectedValues);
            $selectedCountText = htmlspecialchars(__('admin.common.selected', ['count' => $count]));
            $clearAllText = htmlspecialchars(__('admin.common.deselect_all'));
            $html .= "<div class='custom-select-footer px-3.5 py-2 border-t border-dark-border flex items-center justify-between' data-select-footer>";
            $html .= "<span class='text-[11px] text-dark-muted' data-select-count>{$selectedCountText}</span>";
            $html .= "<button type='button' class='text-[11px] text-brand-500 hover:text-brand-400 font-semibold transition-colors' data-select-clear>{$clearAllText}</button>";
            $html .= "</div>";
        }

        $html .= "</div>";
        $html .= "</div>";

        return $html;
    }

    public function renderFieldsOnly(): string
    {
        $html = "";
        foreach ($this->fields as $field) {
            $html .= $this->renderField($field);
        }
        return $html;
    }

    public function render(): string
    {
        if (!$this->wrapForm) {
            return $this->renderFieldsOnly();
        }

        $action = htmlspecialchars($this->action);
        $method = htmlspecialchars($this->method);

        $hasFileField = false;
        foreach ($this->fields as $f) {
            if (($f['type'] ?? '') === 'file') {
                $hasFileField = true;
                break;
            }
        }
        $enctypeAttr = $hasFileField ? " enctype='multipart/form-data'" : '';

        $attrHtml = '';
        foreach ($this->attributes as $attrKey => $attrVal) {
            $attrHtml .= ' ' . htmlspecialchars((string)$attrKey, ENT_QUOTES, 'UTF-8') . "='" . htmlspecialchars((string)$attrVal, ENT_QUOTES, 'UTF-8') . "'";
        }

        $html = "<form action='{$action}' method='{$method}'{$enctypeAttr} class='space-y-4'{$attrHtml}>";
        if (strtoupper($this->method) !== 'GET' && class_exists(\App\Http\Middlewares\CsrfMiddleware::class)) {
            $html .= \App\Http\Middlewares\CsrfMiddleware::getField();
        }
        $html .= $this->renderFieldsOnly();
        $submitBtnLabel = $this->submitLabel ?? (string)__('admin.common.submit');
        $html .= "<div class='flex justify-end gap-3 pt-2'>";
        $html .= "<button type='submit' class='{$this->submitClass}'>" . htmlspecialchars($submitBtnLabel) . "</button>";
        $html .= "</div>";
        $html .= "</form>";

        return $html;
    }
}
