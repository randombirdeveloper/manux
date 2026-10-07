<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class ManuxExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('component', [$this, 'renderComponent'], ['is_safe' => ['html']]),
            new TwigFunction('slot', [$this, 'renderSlot'], ['is_safe' => ['html']]),
            new TwigFunction('MANUX_TOPICS', [$this, 'renderTopics'], ['is_safe' => ['html']]),
            new TwigFunction('trans', [$this, 'trans']),
            new TwigFunction('__', [$this, 'trans']),
            new TwigFunction('route', [$this, 'route']),
            new TwigFunction('endpoint_url', [$this, 'endpointUrl']),
            new TwigFunction('universal', [$this, 'universal']),
            new TwigFunction('asset', [$this, 'asset']),
            new TwigFunction('theme_asset', [$this, 'themeAsset']),
            new TwigFunction('csrf_token', [$this, 'csrfToken']),
            new TwigFunction('csrf_field', [$this, 'csrfField'], ['is_safe' => ['html']]),
        ];
    }

    public function renderComponent(string $name, array $props = [], array $slots = []): string
    {
        $registry = ComponentRegistry::getInstance();
        $component = $registry->get($name);
        if ($component === null) {
            $normalized = str_replace('_', '-', $name);
            $component = $registry->get($normalized);
        }

        if ($component === null) {
            return '';
        }

        return $component->render($props, $slots);
    }

    public function renderSlot(string $name, array $context = []): string
    {
        return SlotRegistry::render($name, $context);
    }

    public function renderTopics(array $props = []): string
    {
        if (isset($props['limit'])) {
            $props['limit'] = max(1, min(50, (int)$props['limit']));
        }

        return $this->renderComponent('thread-list', $props);
    }

    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        if (function_exists('__')) {
            return __($key, $replace, $locale);
        }
        return $key;
    }

    public function route(string $name, array $params = [], ?string $locale = null): string
    {
        if (function_exists('route')) {
            return route($name, $params, $locale);
        }
        return '/' . ltrim($name, '/');
    }

    public function endpointUrl(string $key, array $params = []): string
    {
        if (function_exists('endpoint_url')) {
            return endpoint_url($key, $params);
        }
        return '/' . ltrim($key, '/');
    }

    public function universal(string $key, array $replace = []): mixed
    {
        if (function_exists('universal')) {
            return universal($key, $replace);
        }
        return $key;
    }

    public function asset(string $path): string
    {
        if (function_exists('asset')) {
            return asset($path);
        }
        return '/' . ltrim($path, '/');
    }

    public function themeAsset(string $path): string
    {
        if (function_exists('theme_asset')) {
            return theme_asset($path);
        }
        return '/' . ltrim($path, '/');
    }

    public function csrfToken(): string
    {
        if (function_exists('csrf_token')) {
            return (string)csrf_token();
        }
        return '';
    }

    public function csrfField(): string
    {
        if (function_exists('csrf_field')) {
            return (string)csrf_field();
        }
        return '';
    }
}
