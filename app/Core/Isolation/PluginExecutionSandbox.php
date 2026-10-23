<?php

declare(strict_types=1);

namespace App\Core\Isolation;

use App\Enums\IsolationLayer;
use Throwable;

final class PluginExecutionSandbox
{
    public static function executeAction(?string $ownerId, string $hookTag, callable $callback, array $args = []): void
    {
        if ($ownerId !== null && CoreIsolationBoundary::isQuarantined($ownerId)) {
            return;
        }

        $obLevel = ob_get_level();
        try {
            call_user_func_array($callback, $args);
        } catch (Throwable $e) {
            self::restoreOutputBuffers($obLevel);
            CoreIsolationBoundary::recordFault(
                IsolationLayer::Plugin,
                $ownerId ?? 'hook:' . $hookTag,
                'hook.action:' . $hookTag,
                $e
            );
        }
    }

    public static function executeFilter(?string $ownerId, string $hookTag, callable $callback, mixed $currentValue, array $args = []): mixed
    {
        if ($ownerId !== null && CoreIsolationBoundary::isQuarantined($ownerId)) {
            return $currentValue;
        }

        $obLevel = ob_get_level();
        try {
            $result = call_user_func_array($callback, array_merge([$currentValue], $args));
            if (is_array($currentValue) && !is_array($result)) {
                return $currentValue;
            }
            return $result;
        } catch (Throwable $e) {
            self::restoreOutputBuffers($obLevel);
            CoreIsolationBoundary::recordFault(
                IsolationLayer::Plugin,
                $ownerId ?? 'filter:' . $hookTag,
                'hook.filter:' . $hookTag,
                $e
            );
            return $currentValue;
        }
    }

    public static function executeSlot(?string $ownerId, string $slotName, callable $renderer): string
    {
        if ($ownerId !== null && CoreIsolationBoundary::isQuarantined($ownerId)) {
            return '';
        }

        $obLevel = ob_get_level();
        try {
            return (string)$renderer();
        } catch (Throwable $e) {
            self::restoreOutputBuffers($obLevel);
            CoreIsolationBoundary::recordFault(
                IsolationLayer::Plugin,
                $ownerId ?? 'slot:' . $slotName,
                'slot.render:' . $slotName,
                $e
            );
            return '';
        }
    }

    public static function executeComponent(?string $ownerId, string $componentName, callable $renderer): string
    {
        if ($ownerId !== null && CoreIsolationBoundary::isQuarantined($ownerId)) {
            return '';
        }

        $obLevel = ob_get_level();
        try {
            return (string)$renderer();
        } catch (Throwable $e) {
            self::restoreOutputBuffers($obLevel);
            CoreIsolationBoundary::recordFault(
                IsolationLayer::Plugin,
                $ownerId ?? 'component:' . $componentName,
                'component.render:' . $componentName,
                $e
            );
            return '';
        }
    }

    public static function executeShortcode(string $shortcodeName, callable $callback, array $params = []): string
    {
        $obLevel = ob_get_level();
        try {
            return (string)call_user_func($callback, $params);
        } catch (Throwable $e) {
            self::restoreOutputBuffers($obLevel);
            CoreIsolationBoundary::recordFault(
                IsolationLayer::View,
                'shortcode:' . $shortcodeName,
                'shortcode.parse:' . $shortcodeName,
                $e,
                false
            );
            return '';
        }
    }

    public static function executeListener(string $eventClass, callable $invocation, ?string $ownerId = null): void
    {
        if ($ownerId !== null && CoreIsolationBoundary::isQuarantined($ownerId)) {
            return;
        }

        $obLevel = ob_get_level();
        try {
            $invocation();
        } catch (Throwable $e) {
            self::restoreOutputBuffers($obLevel);
            CoreIsolationBoundary::recordFault(
                IsolationLayer::Event,
                $ownerId ?? 'event:' . $eventClass,
                'event.dispatch:' . $eventClass,
                $e
            );
        }
    }

    public static function restoreOutputBuffers(int $targetLevel): void
    {
        while (ob_get_level() > $targetLevel) {
            @ob_end_clean();
        }
    }
}
