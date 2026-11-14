<?php

declare(strict_types=1);

use App\Core\Container;
use App\I18n\Translator;

if (!function_exists('confirmation_dataset')) {
    function confirmation_dataset(string $endpoint, string $method = 'POST'): string
    {
        $escapedEndpoint = sanitize($endpoint);
        $escapedMethod = sanitize(strtoupper($method));
        $escapedToken = sanitize(\App\Http\Middlewares\CsrfMiddleware::getToken());

        return "data-endpoint='{$escapedEndpoint}' data-method='{$escapedMethod}' data-csrf='{$escapedToken}'";
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return \App\Http\Middlewares\CsrfMiddleware::getField();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \App\Http\Middlewares\CsrfMiddleware::getToken();
    }
}

if (!function_exists('sanitize')) {
    function sanitize(mixed $value, string $context = 'text'): string
    {
        return \App\Security\Sanitizer::clean($value, $context);
    }
}

if (!function_exists('e')) {
    function e(mixed $value, string $context = 'text'): string
    {
        return sanitize($value, $context);
    }
}

if (!function_exists('csp_nonce')) {
    function csp_nonce(): string
    {
        if (function_exists('app') && app()->hasBindingOrInstance(\App\Http\Security\CspNonceProvider::class)) {
            return app(\App\Http\Security\CspNonceProvider::class)->getNonce();
        }
        return \App\Http\Security\CspNonceProvider::current()->getNonce();
    }
}
