<?php

declare(strict_types=1);

namespace App\View\Form;

use App\Core\FileLoader;

final class FormComponentsRenderer
{
    public static function input(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name : 'input_' . bin2hex(random_bytes(4))));
        $type = (string)($props['type'] ?? 'text');
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $value = isset($props['value']) ? (string)$props['value'] : '';
        $placeholder = isset($props['placeholder']) ? (string)$props['placeholder'] : '';
        $icon = isset($props['icon']) && trim((string)$props['icon']) !== '' ? trim((string)$props['icon']) : null;
        $trailIcon = isset($props['trail_icon']) && trim((string)$props['trail_icon']) !== '' ? trim((string)$props['trail_icon']) : null;
        $class = (string)($props['class'] ?? 'form-control w-full');
        $groupClass = (string)($props['group_class'] ?? 'form-group space-y-1.5');
        $wrap = $props['wrap'] ?? true;

        if ($icon !== null && !str_contains($class, 'input-with-icon')) {
            $class = trim($class . ' input-with-icon');
        }
        if ($trailIcon !== null && !str_contains($class, 'input-with-trail')) {
            $class = trim($class . ' input-with-trail');
        }

        $attrStr = 'type="' . sanitize($type) . '" id="' . sanitize($id) . '" name="' . sanitize($name) . '" class="' . sanitize($class) . '"';
        if ($value !== '') {
            $attrStr .= ' value="' . sanitize($value) . '"';
        }
        if ($placeholder !== '') {
            $attrStr .= ' placeholder="' . sanitize($placeholder) . '"';
        }
        if (!empty($props['required'])) {
            $attrStr .= ' required';
        }
        if (isset($props['autocomplete'])) {
            $attrStr .= ' autocomplete="' . sanitize((string)$props['autocomplete']) . '"';
        }
        if (isset($props['minlength'])) {
            $attrStr .= ' minlength="' . (int)$props['minlength'] . '"';
        }
        if (isset($props['maxlength'])) {
            $attrStr .= ' maxlength="' . (int)$props['maxlength'] . '"';
        }
        if (isset($props['min'])) {
            $attrStr .= ' min="' . sanitize((string)$props['min']) . '"';
        }
        if (isset($props['max'])) {
            $attrStr .= ' max="' . sanitize((string)$props['max']) . '"';
        }
        if (isset($props['step'])) {
            $attrStr .= ' step="' . sanitize((string)$props['step']) . '"';
        }
        if (isset($props['pattern'])) {
            $attrStr .= ' pattern="' . sanitize((string)$props['pattern']) . '"';
        }
        if (!empty($props['disabled'])) {
            $attrStr .= ' disabled';
        }
        if (!empty($props['readonly'])) {
            $attrStr .= ' readonly';
        }
        foreach ((array)($props['attrs'] ?? []) as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        $inputHtml = FileLoader::capture('theme.default.form.controls', [
            'controlMode' => 'input',
            'attrStr' => $attrStr,
        ]);
        if ($icon !== null || $trailIcon !== null) {
            $inputHtml = self::wrapIcons($inputHtml, $icon, $trailIcon);
        }

        return (!$wrap || $label === null) ? $inputHtml : self::wrapLabelGroup($id, $label, $inputHtml, !empty($props['required']), $props['help'] ?? null, $props['error'] ?? null, $groupClass);
    }

    public static function textarea(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name : 'textarea_' . bin2hex(random_bytes(4))));
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $value = isset($props['value']) ? (string)$props['value'] : '';
        $icon = isset($props['icon']) && trim((string)$props['icon']) !== '' ? trim((string)$props['icon']) : null;
        $class = (string)($props['class'] ?? 'form-control w-full');
        $groupClass = (string)($props['group_class'] ?? 'form-group space-y-1.5');
        $wrap = $props['wrap'] ?? true;

        if ($icon !== null && !str_contains($class, 'input-with-icon')) {
            $class = trim($class . ' input-with-icon');
        }

        $attrStr = 'id="' . sanitize($id) . '" name="' . sanitize($name) . '" rows="' . (int)($props['rows'] ?? 4) . '" class="' . sanitize($class) . '"';
        if (isset($props['placeholder']) && (string)$props['placeholder'] !== '') {
            $attrStr .= ' placeholder="' . sanitize((string)$props['placeholder']) . '"';
        }
        if (!empty($props['required'])) {
            $attrStr .= ' required';
        }
        if (isset($props['maxlength'])) {
            $attrStr .= ' maxlength="' . (int)$props['maxlength'] . '"';
        }
        if (!empty($props['disabled'])) {
            $attrStr .= ' disabled';
        }
        if (!empty($props['readonly'])) {
            $attrStr .= ' readonly';
        }
        foreach ((array)($props['attrs'] ?? []) as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        $textareaHtml = FileLoader::capture('theme.default.form.controls', [
            'controlMode' => 'textarea',
            'attrStr' => $attrStr,
            'value' => $value,
        ]);
        if ($icon !== null) {
            $textareaHtml = self::wrapIcons($textareaHtml, $icon, null, true);
        }

        return (!$wrap || $label === null) ? $textareaHtml : self::wrapLabelGroup($id, $label, $textareaHtml, !empty($props['required']), $props['help'] ?? null, $props['error'] ?? null, $groupClass);
    }

    public static function checkbox(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name : 'checkbox_' . bin2hex(random_bytes(4))));
        $value = (string)($props['value'] ?? '1');
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $description = isset($props['description']) ? (string)$props['description'] : null;
        $class = (string)($props['class'] ?? (!empty($props['switch']) ? 'form-switch' : 'form-checkbox'));
        $containerClass = (string)($props['container_class'] ?? 'custom-control-label');

        $attrStr = 'type="checkbox" id="' . sanitize($id) . '" name="' . sanitize($name) . '" value="' . sanitize($value) . '" class="' . sanitize($class) . '"';
        if (!empty($props['checked'])) {
            $attrStr .= ' checked';
        }
        if (!empty($props['disabled'])) {
            $attrStr .= ' disabled';
        }
        if (!empty($props['required'])) {
            $attrStr .= ' required';
        }
        foreach ((array)($props['attrs'] ?? []) as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        return FileLoader::capture('theme.default.form.controls', [
            'controlMode' => 'checkbox',
            'attrStr' => $attrStr,
            'id' => $id,
            'label' => $label,
            'description' => $description,
            'containerClass' => $containerClass,
            'showRequiredStar' => !empty($props['required']),
            'requiredTooltip' => (string)__('errors.required_field'),
        ]);
    }

    public static function radio(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $value = (string)($props['value'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $value) : 'radio_' . bin2hex(random_bytes(4))));
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $description = isset($props['description']) ? (string)$props['description'] : null;
        $containerClass = (string)($props['container_class'] ?? (!empty($props['card']) ? 'custom-radio-card' : 'custom-control-label'));

        $attrStr = 'type="radio" id="' . sanitize($id) . '" name="' . sanitize($name) . '" value="' . sanitize($value) . '" class="' . sanitize((string)($props['class'] ?? 'form-radio')) . '"';
        if (!empty($props['checked'])) {
            $attrStr .= ' checked';
        }
        if (!empty($props['disabled'])) {
            $attrStr .= ' disabled';
        }
        if (!empty($props['required'])) {
            $attrStr .= ' required';
        }
        foreach ((array)($props['attrs'] ?? []) as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        return FileLoader::capture('theme.default.form.controls', [
            'controlMode' => 'radio',
            'attrStr' => $attrStr,
            'id' => $id,
            'label' => $label,
            'description' => $description,
            'containerClass' => $containerClass,
            'showRequiredStar' => false,
            'requiredTooltip' => '',
        ]);
    }

    public static function select(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name : 'select_' . bin2hex(random_bytes(4))));
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $options = (array)($props['options'] ?? []);
        $selected = $props['value'] ?? ($props['selected'] ?? null);
        $placeholder = isset($props['placeholder']) ? (string)$props['placeholder'] : null;
        $icon = isset($props['icon']) && trim((string)$props['icon']) !== '' ? trim((string)$props['icon']) : null;
        $trailIcon = isset($props['trail_icon']) && trim((string)$props['trail_icon']) !== '' ? trim((string)$props['trail_icon']) : null;
        $class = (string)($props['class'] ?? 'form-select form-control w-full');
        $groupClass = (string)($props['group_class'] ?? 'form-group space-y-1.5');
        $wrap = $props['wrap'] ?? true;

        if ($icon !== null && !str_contains($class, 'input-with-icon')) {
            $class = trim($class . ' input-with-icon');
        }
        if ($trailIcon !== null && !str_contains($class, 'input-with-trail')) {
            $class = trim($class . ' input-with-trail');
        }

        $attrStr = 'id="' . sanitize($id) . '" name="' . sanitize($name) . '" class="' . sanitize($class) . '"';
        if (!empty($props['required'])) {
            $attrStr .= ' required';
        }
        if (!empty($props['disabled'])) {
            $attrStr .= ' disabled';
        }
        foreach ((array)($props['attrs'] ?? []) as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        $optionsList = [];
        foreach ($options as $optKey => $optVal) {
            if (is_array($optVal) || is_object($optVal)) {
                $obj = (object)$optVal;
                $val = (string)($obj->value ?? ($obj->id ?? ($obj->key ?? $optKey)));
                $lbl = (string)($obj->label ?? ($obj->name ?? ($obj->title ?? $val)));
            } else {
                $val = (string)$optKey;
                $lbl = (string)$optVal;
            }
            $optionsList[] = [
                'val' => $val,
                'label' => $lbl,
                'selected' => ($selected !== null && (string)$selected === $val),
            ];
        }

        $selectHtml = FileLoader::capture('theme.default.form.controls', [
            'controlMode' => 'select',
            'attrStr' => $attrStr,
            'placeholder' => $placeholder,
            'optionsList' => $optionsList,
        ]);
        if ($icon !== null || $trailIcon !== null) {
            $selectHtml = self::wrapIcons($selectHtml, $icon, $trailIcon);
        }

        return (!$wrap || $label === null) ? $selectHtml : self::wrapLabelGroup($id, $label, $selectHtml, !empty($props['required']), $props['help'] ?? null, $props['error'] ?? null, $groupClass);
    }

    private static function wrapIcons(string $fieldHtml, ?string $leadIcon, ?string $trailIcon = null, bool $hasTextarea = false): string
    {
        $resolve = static function (?string $icon): array {
            if ($icon === null) {
                return ['', ''];
            }
            if (str_starts_with($icon, '<') && str_contains($icon, 'svg')) {
                return [$icon, ''];
            }
            $norm = function_exists('normalize_fa_icon') ? normalize_fa_icon($icon) : (str_starts_with($icon, 'fa-') ? $icon : 'fa-solid fa-' . $icon);
            return ['', $norm];
        };
        [$leadSvg, $leadNorm] = $resolve($leadIcon);
        [$trailSvg, $trailNorm] = $resolve($trailIcon);

        return FileLoader::capture('theme.default.form.controls', [
            'controlMode' => 'icon_wrap',
            'wrapClass' => 'input-icon-wrapper' . ($hasTextarea ? ' has-textarea' : ''),
            'leadSvg' => $leadSvg, 'leadIcon' => $leadNorm,
            'trailSvg' => $trailSvg, 'trailIcon' => $trailNorm,
            'fieldHtml' => $fieldHtml,
        ]);
    }

    private static function wrapLabelGroup(string $id, string $label, string $controlHtml, bool $required, ?string $help, ?string $error, string $groupClass): string
    {
        $errorHtml = ($error !== null && trim($error) !== '')
            ? renderStatusCard(['variant' => 'danger', 'icon' => 'fa-solid fa-circle-exclamation', 'message' => (string)$error, 'compact' => true, 'minimal' => true, 'motion' => false, 'role' => 'alert', 'class' => 'form-error mt-1'])
            : '';

        return FileLoader::capture('theme.default.form.controls', [
            'controlMode' => 'group_wrap', 'id' => $id, 'label' => $label, 'controlHtml' => $controlHtml,
            'required' => $required, 'requiredTooltip' => (string)__('errors.required_field'),
            'help' => $help !== null ? (string)$help : null, 'errorHtml' => $errorHtml, 'groupClass' => $groupClass,
        ]);
    }
}
