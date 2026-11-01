<?php

declare(strict_types=1);

use App\Core\Container;
use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;
use Framework\Contracts\Extension\ExtensionRuntimeSnapshot;

if (!function_exists('app')) {
    function app(?string $abstract = null): mixed
    {
        $container = Container::getInstance();

        if ($abstract === null) {
            return $container;
        }

        return $container->get($abstract);
    }
}

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return \App\Core\Config::get('');
        }
        return \App\Core\Config::get($key, $default);
    }
}

if (!function_exists('extension_active')) {
    function extension_active(string $id): bool
    {
        $normalizedId = strtolower(str_replace('-', '_', $id));
        $container = Container::getInstance();
        if ($container !== null && $container->has(ExtensionFeatureAvailabilityInterface::class)) {
            $availability = $container->get(ExtensionFeatureAvailabilityInterface::class);
            if ($availability instanceof ExtensionFeatureAvailabilityInterface) {
                return $availability->isExtensionActive($normalizedId);
            }
        }

        if ($container !== null && $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)) {
            $runtime = $container->get(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class);
            if ($runtime instanceof \Framework\Contracts\Extension\ExtensionRuntimeInterface) {
                return $runtime->isExtensionActive($normalizedId);
            }
        }

        if ($container !== null && $container->has(CompiledRuntimeSnapshot::class)) {
            $snapshot = $container->get(CompiledRuntimeSnapshot::class);
            if ($snapshot instanceof CompiledRuntimeSnapshot) {
                return $snapshot->isExtensionActive($normalizedId);
            }
        }

        if ($container->has(ExtensionRuntimeSnapshot::class)) {
            $snapshot = $container->get(ExtensionRuntimeSnapshot::class);
            if ($snapshot instanceof ExtensionRuntimeSnapshot) {
                return $snapshot->isExtensionActive($normalizedId);
            }
        }

        return false;
    }
}

if (!function_exists('plugin_active')) {
    function plugin_active(string $nameOrSlug): bool
    {
        return extension_active($nameOrSlug);
    }
}

if (!function_exists('plugin_url')) {
    function plugin_url(string $pluginName, string $routeName, array $params = []): ?string
    {
        return plugin_active($pluginName) ? route($routeName, $params) : null;
    }
}

if (!function_exists('plugin_link')) {
    function plugin_link(string $pluginName, string $routeName, string $label, array $attributes = [], array $params = []): string
    {
        if (!plugin_active($pluginName)) {
            return '';
        }
        $url = sanitize(function_exists('route') ? route($routeName, $params) : $routeName);
        $attrStr = '';
        foreach ($attributes as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }
        return trim(\App\Core\FileLoader::capture('theme.default.ui.plugin_link', [
            'url' => $url,
            'attrStr' => $attrStr,
            'label' => sanitize($label),
        ]));
    }
}

if (!function_exists('render_plugin_hook')) {
    function render_plugin_hook(string $hookName, mixed ...$args): string
    {
        return \App\View\Theme\ThemeHookEngine::getInstance()->renderHook($hookName, $args);
    }
}

if (!function_exists('render_slot')) {
    function render_slot(string $slotName, array $context = []): string
    {
        return \App\View\SlotRegistry::render($slotName, $context);
    }
}

if (!function_exists('current_user_id')) {
    function current_user_id(): ?int
    {
        return \App\Http\Helpers\WebAuthHelper::getUserId();
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return \App\Http\Helpers\WebAuthHelper::isLoggedIn();
    }
}

if (!function_exists('current_user_avatar')) {
    function current_user_avatar(?int $userId = null): string
    {
        return \App\Http\Helpers\WebAuthHelper::getUserAvatar($userId);
    }
}

if (!function_exists('unread_notifications_count')) {
    function unread_notifications_count(?int $userId = null): int
    {
        return \App\View\Components\HeaderViewComposer::getUnreadNotificationsCount($userId);
    }
}

if (!function_exists('current_user_has_capability')) {
    function current_user_has_capability(\Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|\BackedEnum|string $capability, ?int $userId = null): bool
    {
        return \App\Http\Helpers\WebAuthHelper::hasCapability($capability, $userId);
    }
}
