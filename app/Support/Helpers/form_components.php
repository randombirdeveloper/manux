<?php

declare(strict_types=1);

if (!function_exists('render_form_input')) {
    function render_form_input(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name : 'input_' . bin2hex(random_bytes(4))));
        $type = (string)($props['type'] ?? 'text');
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $value = isset($props['value']) ? (string)$props['value'] : '';
        $placeholder = isset($props['placeholder']) ? (string)$props['placeholder'] : '';
        $icon = isset($props['icon']) && trim((string)$props['icon']) !== '' ? trim((string)$props['icon']) : null;
        $trailIcon = isset($props['trail_icon']) && trim((string)$props['trail_icon']) !== '' ? trim((string)$props['trail_icon']) : null;
        $required = !empty($props['required']);
        $autocomplete = isset($props['autocomplete']) ? (string)$props['autocomplete'] : null;
        $minlength = isset($props['minlength']) ? (int)$props['minlength'] : null;
        $maxlength = isset($props['maxlength']) ? (int)$props['maxlength'] : null;
        $min = isset($props['min']) ? (string)$props['min'] : null;
        $max = isset($props['max']) ? (string)$props['max'] : null;
        $step = isset($props['step']) ? (string)$props['step'] : null;
        $pattern = isset($props['pattern']) ? (string)$props['pattern'] : null;
        $disabled = !empty($props['disabled']);
        $readonly = !empty($props['readonly']);
        $help = isset($props['help']) ? (string)$props['help'] : null;
        $error = isset($props['error']) ? (string)$props['error'] : null;
        $class = (string)($props['class'] ?? 'form-control w-full');
        $groupClass = (string)($props['group_class'] ?? 'form-group space-y-1.5');
        $wrap = $props['wrap'] ?? true;
        $attrs = (array)($props['attrs'] ?? []);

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
        if ($required) {
            $attrStr .= ' required';
        }
        if ($autocomplete !== null) {
            $attrStr .= ' autocomplete="' . sanitize($autocomplete) . '"';
        }
        if ($minlength !== null) {
            $attrStr .= ' minlength="' . $minlength . '"';
        }
        if ($maxlength !== null) {
            $attrStr .= ' maxlength="' . $maxlength . '"';
        }
        if ($min !== null) {
            $attrStr .= ' min="' . sanitize($min) . '"';
        }
        if ($max !== null) {
            $attrStr .= ' max="' . sanitize($max) . '"';
        }
        if ($step !== null) {
            $attrStr .= ' step="' . sanitize($step) . '"';
        }
        if ($pattern !== null) {
            $attrStr .= ' pattern="' . sanitize($pattern) . '"';
        }
        if ($disabled) {
            $attrStr .= ' disabled';
        }
        if ($readonly) {
            $attrStr .= ' readonly';
        }
        foreach ($attrs as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        $inputHtml = '<input ' . $attrStr . ' />';

        if ($icon !== null || $trailIcon !== null) {
            $leadHtml = '';
            if ($icon !== null) {
                if (str_starts_with($icon, '<svg')) {
                    $leadHtml = '<span class="input-icon-lead" aria-hidden="true">' . $icon . '</span>';
                } else {
                    $norm = normalize_fa_icon($icon);
                    $leadHtml = '<span class="input-icon-lead" aria-hidden="true"><i class="' . sanitize($norm) . '"></i></span>';
                }
            }

            $trailHtml = '';
            if ($trailIcon !== null) {
                if (str_starts_with($trailIcon, '<svg')) {
                    $trailHtml = '<span class="input-icon-trail" aria-hidden="true">' . $trailIcon . '</span>';
                } else {
                    $norm = normalize_fa_icon($trailIcon);
                    $trailHtml = '<span class="input-icon-trail" aria-hidden="true"><i class="' . sanitize($norm) . '"></i></span>';
                }
            }

            $inputHtml = '<div class="input-icon-wrapper">' . $leadHtml . $inputHtml . $trailHtml . '</div>';
        }

        if (!$wrap || $label === null) {
            return $inputHtml;
        }

        $reqStar = $required ? ' <span class="form-label-required text-danger" aria-hidden="true">*</span>' : '';
        $labelHtml = '<label for="' . sanitize($id) . '" class="block text-sm font-semibold text-color">' . sanitize($label) . $reqStar . '</label>';
        $helpHtml = $help !== null ? '<p class="text-xs text-muted mt-1">' . sanitize($help) . '</p>' : '';
        $errorHtml = $error !== null ? '<p class="form-error text-xs text-danger mt-1">' . sanitize($error) . '</p>' : '';

        return '<div class="' . sanitize($groupClass) . '">' . $labelHtml . $inputHtml . $helpHtml . $errorHtml . '</div>';
    }
}

if (!function_exists('render_form_textarea')) {
    function render_form_textarea(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name : 'textarea_' . bin2hex(random_bytes(4))));
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $value = isset($props['value']) ? (string)$props['value'] : '';
        $placeholder = isset($props['placeholder']) ? (string)$props['placeholder'] : '';
        $icon = isset($props['icon']) && trim((string)$props['icon']) !== '' ? trim((string)$props['icon']) : null;
        $required = !empty($props['required']);
        $rows = (int)($props['rows'] ?? 4);
        $maxlength = isset($props['maxlength']) ? (int)$props['maxlength'] : null;
        $disabled = !empty($props['disabled']);
        $readonly = !empty($props['readonly']);
        $help = isset($props['help']) ? (string)$props['help'] : null;
        $error = isset($props['error']) ? (string)$props['error'] : null;
        $class = (string)($props['class'] ?? 'form-control w-full');
        $groupClass = (string)($props['group_class'] ?? 'form-group space-y-1.5');
        $wrap = $props['wrap'] ?? true;
        $attrs = (array)($props['attrs'] ?? []);

        if ($icon !== null && !str_contains($class, 'input-with-icon')) {
            $class = trim($class . ' input-with-icon');
        }

        $attrStr = 'id="' . sanitize($id) . '" name="' . sanitize($name) . '" rows="' . $rows . '" class="' . sanitize($class) . '"';
        if ($placeholder !== '') {
            $attrStr .= ' placeholder="' . sanitize($placeholder) . '"';
        }
        if ($required) {
            $attrStr .= ' required';
        }
        if ($maxlength !== null) {
            $attrStr .= ' maxlength="' . $maxlength . '"';
        }
        if ($disabled) {
            $attrStr .= ' disabled';
        }
        if ($readonly) {
            $attrStr .= ' readonly';
        }
        foreach ($attrs as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        $textareaHtml = '<textarea ' . $attrStr . '>' . sanitize($value) . '</textarea>';

        if ($icon !== null) {
            if (str_starts_with($icon, '<svg')) {
                $leadHtml = '<span class="input-icon-lead" aria-hidden="true">' . $icon . '</span>';
            } else {
                $norm = normalize_fa_icon($icon);
                $leadHtml = '<span class="input-icon-lead" aria-hidden="true"><i class="' . sanitize($norm) . '"></i></span>';
            }
            $textareaHtml = '<div class="input-icon-wrapper has-textarea">' . $leadHtml . $textareaHtml . '</div>';
        }

        if (!$wrap || $label === null) {
            return $textareaHtml;
        }

        $reqStar = $required ? ' <span class="form-label-required text-danger" aria-hidden="true">*</span>' : '';
        $labelHtml = '<label for="' . sanitize($id) . '" class="block text-sm font-semibold text-color">' . sanitize($label) . $reqStar . '</label>';
        $helpHtml = $help !== null ? '<p class="text-xs text-muted mt-1">' . sanitize($help) . '</p>' : '';
        $errorHtml = $error !== null ? '<p class="form-error text-xs text-danger mt-1">' . sanitize($error) . '</p>' : '';

        return '<div class="' . sanitize($groupClass) . '">' . $labelHtml . $textareaHtml . $helpHtml . $errorHtml . '</div>';
    }
}

if (!function_exists('render_form_checkbox')) {
    function render_form_checkbox(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name : 'checkbox_' . bin2hex(random_bytes(4))));
        $value = (string)($props['value'] ?? '1');
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $description = isset($props['description']) ? (string)$props['description'] : null;
        $checked = !empty($props['checked']);
        $disabled = !empty($props['disabled']);
        $required = !empty($props['required']);
        $isSwitch = !empty($props['switch']);
        $class = (string)($props['class'] ?? ($isSwitch ? 'form-switch' : 'form-checkbox'));
        $containerClass = (string)($props['container_class'] ?? 'custom-control-label');
        $attrs = (array)($props['attrs'] ?? []);

        $attrStr = 'type="checkbox" id="' . sanitize($id) . '" name="' . sanitize($name) . '" value="' . sanitize($value) . '" class="' . sanitize($class) . '"';
        if ($checked) {
            $attrStr .= ' checked';
        }
        if ($disabled) {
            $attrStr .= ' disabled';
        }
        if ($required) {
            $attrStr .= ' required';
        }
        foreach ($attrs as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        $inputHtml = '<input ' . $attrStr . ' />';
        if ($label === null && $description === null) {
            return $inputHtml;
        }

        $textHtml = '<span class="custom-control-text">';
        if ($label !== null) {
            $reqStar = $required ? ' <span class="form-label-required text-danger" aria-hidden="true">*</span>' : '';
            $textHtml .= '<span class="custom-control-title">' . sanitize($label) . $reqStar . '</span>';
        }
        if ($description !== null) {
            $textHtml .= '<span class="custom-control-desc">' . sanitize($description) . '</span>';
        }
        $textHtml .= '</span>';

        return '<label for="' . sanitize($id) . '" class="' . sanitize($containerClass) . '">' . $inputHtml . $textHtml . '</label>';
    }
}

if (!function_exists('render_form_radio')) {
    function render_form_radio(array $props = []): string
    {
        $name = (string)($props['name'] ?? '');
        $value = (string)($props['value'] ?? '');
        $id = (string)($props['id'] ?? ($name !== '' ? $name . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', $value) : 'radio_' . bin2hex(random_bytes(4))));
        $label = isset($props['label']) ? (string)$props['label'] : null;
        $description = isset($props['description']) ? (string)$props['description'] : null;
        $checked = !empty($props['checked']);
        $disabled = !empty($props['disabled']);
        $required = !empty($props['required']);
        $card = !empty($props['card']);
        $class = (string)($props['class'] ?? 'form-radio');
        $containerClass = (string)($props['container_class'] ?? ($card ? 'custom-radio-card' : 'custom-control-label'));
        $attrs = (array)($props['attrs'] ?? []);

        $attrStr = 'type="radio" id="' . sanitize($id) . '" name="' . sanitize($name) . '" value="' . sanitize($value) . '" class="' . sanitize($class) . '"';
        if ($checked) {
            $attrStr .= ' checked';
        }
        if ($disabled) {
            $attrStr .= ' disabled';
        }
        if ($required) {
            $attrStr .= ' required';
        }
        foreach ($attrs as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }

        $inputHtml = '<input ' . $attrStr . ' />';
        if ($label === null && $description === null) {
            return $inputHtml;
        }

        $textHtml = '<span class="custom-control-text">';
        if ($label !== null) {
            $textHtml .= '<span class="custom-control-title">' . sanitize($label) . '</span>';
        }
        if ($description !== null) {
            $textHtml .= '<span class="custom-control-desc">' . sanitize($description) . '</span>';
        }
        $textHtml .= '</span>';

        return '<label for="' . sanitize($id) . '" class="' . sanitize($containerClass) . '">' . $inputHtml . $textHtml . '</label>';
    }
}

