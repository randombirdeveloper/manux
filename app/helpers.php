<?php

declare(strict_types=1);

require_once __DIR__ . '/Core/PsrInterfaces.php';

use App\Core\Container;
use App\I18n\Translator;

if (!function_exists('app')) {
    function app(?string $abstract = null): mixed
    {
        /** @var Container $container */
        static $container = null;

        if ($container === null) {
            $container = Container::getInstance();
        }

        if ($abstract === null) {
            return $container;
        }

        return $container->get($abstract);
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replace = [], ?string $locale = null): string
    {
        if (app()->has(Translator::class)) {
            /** @var Translator $translator */
            $translator = app()->get(Translator::class);
            return $translator->trans($key, $replace, $locale);
        }

        return $key;
    }
}

if (!function_exists('trans')) {
    function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        return __($key, $replace, $locale);
    }
}

if (!function_exists('trans_choice')) {
    function trans_choice(string $key, int|float $number, array $replace = [], ?string $locale = null): string
    {
        if (app()->has(Translator::class)) {
            /** @var Translator $translator */
            $translator = app()->get(Translator::class);
            return $translator->choice($key, $number, $replace, $locale);
        }

        return $key;
    }
}

