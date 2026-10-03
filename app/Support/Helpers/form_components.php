<?php

declare(strict_types=1);

use App\View\Form\FormComponentsRenderer;

if (!function_exists('render_form_input')) {
    function render_form_input(array $props = []): string
    {
        return FormComponentsRenderer::input($props);
    }
}

if (!function_exists('render_form_textarea')) {
    function render_form_textarea(array $props = []): string
    {
        return FormComponentsRenderer::textarea($props);
    }
}

if (!function_exists('render_form_checkbox')) {
    function render_form_checkbox(array $props = []): string
    {
        return FormComponentsRenderer::checkbox($props);
    }
}

if (!function_exists('render_form_radio')) {
    function render_form_radio(array $props = []): string
    {
        return FormComponentsRenderer::radio($props);
    }
}

if (!function_exists('render_form_select')) {
    function render_form_select(array $props = []): string
    {
        return FormComponentsRenderer::select($props);
    }
}
