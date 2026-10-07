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

if (!function_exists('plugin_active')) {
    function plugin_active(string $nameOrSlug): bool
    {
        if (class_exists(\App\Plugins\PluginManager::class)) {
            $staticPm = \App\Plugins\PluginManager::getStaticInstance();
            if ($staticPm !== null && $staticPm->getPlugin($nameOrSlug) !== null) {
                return $staticPm->isAttached($nameOrSlug);
            }
        }

        $container = Container::getInstance();
        if ($container !== null && $container->has(ExtensionFeatureAvailabilityInterface::class)) {
            $availability = $container->get(ExtensionFeatureAvailabilityInterface::class);
            if ($availability instanceof ExtensionFeatureAvailabilityInterface) {
                return $availability->isExtensionActive($nameOrSlug);
            }
        }

        if ($container !== null && $container->has(CompiledRuntimeSnapshot::class)) {
            $snapshot = $container->get(CompiledRuntimeSnapshot::class);
            if ($snapshot instanceof CompiledRuntimeSnapshot) {
                return $snapshot->isExtensionActive($nameOrSlug)
                    || $snapshot->isExtensionActive(strtolower($nameOrSlug))
                    || $snapshot->isExtensionActive(str_replace('_', '', strtolower($nameOrSlug)));
            }
        }

        if ($container !== null && $container->has(ExtensionRuntimeSnapshot::class)) {
            $snapshot = $container->get(ExtensionRuntimeSnapshot::class);
            if ($snapshot instanceof ExtensionRuntimeSnapshot) {
                return in_array($nameOrSlug, $snapshot->getActiveIds(), true)
                    || in_array(strtolower($nameOrSlug), array_map('strtolower', $snapshot->getActiveIds()), true);
            }
        }

        return false;
    }
}

if (!function_exists('plugin_url')) {
    function plugin_url(string $pluginName, string $routeName, array $params = []): ?string
    {
        if (!plugin_active($pluginName)) {
            return null;
        }
        return function_exists('route') ? route($routeName, $params) : null;
    }
}

if (!function_exists('plugin_link')) {
    function plugin_link(string $pluginName, string $routeName, string $label, array $attributes = [], array $params = []): string
    {
        if (!plugin_active($pluginName)) {
            return '';
        }
        $url = function_exists('route') ? route($routeName, $params) : '#';
        $attrStr = '';
        foreach ($attributes as $k => $v) {
            $attrStr .= ' ' . sanitize((string)$k) . '="' . sanitize((string)$v) . '"';
        }
        return "<a href='{$url}'{$attrStr}>{$label}</a>";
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

if (!function_exists('register_slot')) {
    function register_slot(string $slotName, string|callable $componentOrCallback, int $priority = 10, array $props = []): void
    {
        \App\View\SlotRegistry::register($slotName, $componentOrCallback, $priority, $props);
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
    function current_user_has_capability(\App\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|\BackedEnum|string $capability, ?int $userId = null): bool
    {
        return \App\Http\Helpers\WebAuthHelper::hasCapability($capability, $userId);
    }
}
