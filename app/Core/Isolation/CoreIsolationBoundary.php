<?php

declare(strict_types=1);

namespace App\Core\Isolation;

use App\Enums\IsolationLayer;
use App\Events\Hook;
use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;
use Psr\Log\LoggerInterface;
use Throwable;

final class CoreIsolationBoundary
{
    private static array $faults = [];
    private static array $quarantinedExtensions = [];
    private static array $failureCounts = [];
    private static int $circuitBreakerThreshold = 5;

    public static function setCircuitBreakerThreshold(int $threshold): void
    {
        self::$circuitBreakerThreshold = max(1, $threshold);
    }

    public static function getCircuitBreakerThreshold(): int
    {
        return self::$circuitBreakerThreshold;
    }

    public static function recordFault(
        IsolationLayer $layer,
        string $ownerId,
        string $phase,
        Throwable $exception,
        bool $autoQuarantineOnThreshold = true
    ): void {
        $normalizedOwner = trim($ownerId) !== '' ? trim($ownerId) : 'unknown';
        self::$failureCounts[$normalizedOwner] = (self::$failureCounts[$normalizedOwner] ?? 0) + 1;

        $entry = [
            'layer' => $layer->value,
            'owner' => $normalizedOwner,
            'phase' => $phase,
            'message' => $exception->getMessage(),
            'exception' => $exception::class,
            'count' => self::$failureCounts[$normalizedOwner],
            'timestamp' => time(),
        ];

        self::$faults[] = $entry;
        if (count(self::$faults) > 250) {
            array_shift(self::$faults);
        }

        self::logFault($entry);

        if (
            $autoQuarantineOnThreshold
            && $normalizedOwner !== 'unknown'
            && $normalizedOwner !== 'core'
            && $normalizedOwner !== 'default'
            && self::$failureCounts[$normalizedOwner] >= self::$circuitBreakerThreshold
        ) {
            self::quarantine($normalizedOwner, $exception->getMessage(), $layer);
        }
    }

    public static function quarantine(string $extensionId, string $reason = '', ?IsolationLayer $layer = null): void
    {
        $normalized = trim($extensionId);
        if ($normalized === '' || $normalized === 'core' || $normalized === 'default') {
            return;
        }

        self::$quarantinedExtensions[$normalized] = [
            'extension_id' => $normalized,
            'reason' => $reason,
            'layer' => ($layer ?? IsolationLayer::Plugin)->value,
            'quarantined_at' => time(),
        ];

        if (class_exists(Hook::class)) {
            Hook::removeHooksByOwner($normalized);
        }
        if (class_exists(SlotRegistry::class)) {
            SlotRegistry::unregisterOwner($normalized);
        }
        if (class_exists(ComponentRegistry::class)) {
            ComponentRegistry::getInstance()->unregisterOwner($normalized);
        }
    }

    public static function isQuarantined(?string $extensionId): bool
    {
        if ($extensionId === null || trim($extensionId) === '') {
            return false;
        }
        $normalized = trim($extensionId);
        if (isset(self::$quarantinedExtensions[$normalized])) {
            return true;
        }
        $alt = str_replace('-', '_', $normalized);
        if (isset(self::$quarantinedExtensions[$alt])) {
            return true;
        }
        $altDash = str_replace('_', '-', $normalized);
        return isset(self::$quarantinedExtensions[$altDash]);
    }

    public static function guardExtensionPhase(
        string $extensionId,
        string $phase,
        callable $operation,
        bool $isCoreModule = false
    ): bool {
        if (!$isCoreModule && self::isQuarantined($extensionId)) {
            return false;
        }

        try {
            $operation();
            return true;
        } catch (Throwable $e) {
            self::recordFault(
                $isCoreModule ? IsolationLayer::Core : IsolationLayer::Plugin,
                $extensionId,
                $phase,
                $e,
                false
            );

            if ($isCoreModule) {
                throw $e;
            }

            self::quarantine($extensionId, $e->getMessage(), IsolationLayer::Core);
            return false;
        }
    }

    public static function getFaults(?IsolationLayer $layer = null): array
    {
        if ($layer === null) {
            return self::$faults;
        }
        return array_values(array_filter(
            self::$faults,
            static fn (array $item): bool => ($item['layer'] ?? '') === $layer->value
        ));
    }

    public static function getQuarantinedExtensions(): array
    {
        return self::$quarantinedExtensions;
    }

    public static function getFailureCount(string $ownerId): int
    {
        return self::$failureCounts[trim($ownerId)] ?? 0;
    }

    public static function reset(): void
    {
        self::$faults = [];
        self::$quarantinedExtensions = [];
        self::$failureCounts = [];
        self::$circuitBreakerThreshold = 5;
    }

    private static function logFault(array $entry): void
    {
        $formatted = sprintf(
            '[%s:%s:%s] %s',
            $entry['layer'],
            $entry['owner'],
            $entry['phase'],
            $entry['message']
        );

        try {
            $container = class_exists(\App\Core\Container::class) ? \App\Core\Container::getInstance() : null;
            if ($container !== null && $container->has(LoggerInterface::class)) {
                $logger = $container->get(LoggerInterface::class);
                if ($logger instanceof LoggerInterface) {
                    $logger->warning($formatted, $entry);
                    return;
                }
            }
        } catch (Throwable) {
            $container = null;
        }

        error_log($formatted);
    }
}
