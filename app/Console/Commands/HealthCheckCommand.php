<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Console\CommandInterface;
use App\Core\Container;
use App\I18n\Translator;
use Psr\Log\LoggerInterface;
use Psr\SimpleCache\CacheInterface;
use Throwable;

final class HealthCheckCommand implements CommandInterface
{
    public function __construct(
        private readonly ?ReadinessProbeInterface $probe = null,
        private readonly ?CacheInterface $cache = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'health:check';
    }

    public function getDescription(): string
    {
        return $this->translator?->trans('debug.cli.health_check_desc') ?? __('debug.cli.health_check_desc');
    }

    public function execute(array $args): int
    {
        $title = $this->translator?->trans('debug.cli.health_check_title') ?? __('debug.cli.health_check_title');
        echo $title . PHP_EOL;

        $colService = $this->translator?->trans('debug.cli.service') ?? __('debug.cli.service');
        $colStatus = $this->translator?->trans('debug.cli.status') ?? __('debug.cli.status');
        $colLatency = $this->translator?->trans('debug.cli.latency') ?? __('debug.cli.latency');

        $statusUp = $this->translator?->trans('debug.cli.service_up') ?? __('debug.cli.service_up');
        $statusDown = $this->translator?->trans('debug.cli.service_down') ?? __('debug.cli.service_down');

        $header = sprintf('%-20s | %-10s | %s', $colService, $colStatus, $colLatency);
        $separator = str_repeat('-', max(10, strlen($header)));
        echo $header . PHP_EOL;
        echo $separator . PHP_EOL;

        $allHealthy = true;

        $dbStart = microtime(true);
        $dbStatus = $statusDown;
        $dbLatency = '0 ms';
        try {
            $readiness = $this->probe ?? (Container::getInstance()->has(ReadinessProbeInterface::class)
                ? Container::getInstance()->get(ReadinessProbeInterface::class)
                : null);
            $checks = $readiness?->checks() ?? [];
            if (!empty($checks['database'])) {
                $dbStatus = $statusUp;
                $dbLatency = sprintf('%.2f ms', (microtime(true) - $dbStart) * 1000.0);
            } else {
                $allHealthy = false;
            }
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(LoggerInterface::class)) {
                app(LoggerInterface::class)->debug($e->getMessage(), ['exception' => $e::class]);
            }
            $allHealthy = false;
        }
        $serviceDb = $this->translator?->trans('debug.cli.service_database') ?? __('debug.cli.service_database');
        $lineDb = sprintf('%-20s | %-10s | %s', $serviceDb, $dbStatus, $dbLatency);
        echo $lineDb . PHP_EOL;

        $cacheStart = microtime(true);
        $cacheStatus = $statusDown;
        $cacheLatency = '0 ms';
        try {
            $cache = $this->cache ?? (Container::getInstance()->has(CacheInterface::class) ? Container::getInstance()->get(CacheInterface::class) : new \App\Cache\Cache());
            $testKey = 'health_check_' . bin2hex(random_bytes(4));
            $cache->set($testKey, 'ok', 5);
            $val = $cache->get($testKey);
            $cache->delete($testKey);
            if ($val === 'ok') {
                $cacheStatus = $statusUp;
                $cacheLatency = sprintf('%.2f ms', (microtime(true) - $cacheStart) * 1000.0);
            } else {
                $allHealthy = false;
            }
        } catch (Throwable $e) {
            if (function_exists('app') && app()->has(LoggerInterface::class)) {
                app(LoggerInterface::class)->debug($e->getMessage(), ['exception' => $e::class]);
            }
            $allHealthy = false;
        }
        $serviceCache = $this->translator?->trans('debug.cli.service_cache') ?? __('debug.cli.service_cache');
        $lineCache = sprintf('%-20s | %-10s | %s', $serviceCache, $cacheStatus, $cacheLatency);
        echo $lineCache . PHP_EOL;

        $mem = sprintf('%.2f MB', memory_get_usage(true) / 1024 / 1024);
        $colMemory = $this->translator?->trans('debug.cli.memory') ?? __('debug.cli.memory');
        $lineMem = sprintf('%-20s : %s', $colMemory, $mem);
        echo $lineMem . PHP_EOL;

        return $allHealthy ? 0 : 1;
    }
}
