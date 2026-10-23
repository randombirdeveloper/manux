<?php

declare(strict_types=1);

namespace Framework\Engine\Installer;

use Framework\Adapter\Http\StandardPipeline;
use Framework\Contracts\Extension\ContributionInstallerInterface;
use Framework\Contracts\Extension\MiddlewareContribution;
use Framework\Contracts\PipelineInterface;
use Psr\Container\ContainerInterface;
use Psr\Http\Server\MiddlewareInterface;

final class MiddlewareInstaller implements ContributionInstallerInterface
{
    private ?PipelineInterface $pipeline;
    private ?ContainerInterface $container;
    private MiddlewareSorter $sorter;
    private array $installedMiddlewares = [];
    private array $deferredContributions = [];

    public function __construct(
        ?PipelineInterface $pipeline = null,
        ?ContainerInterface $container = null,
        ?MiddlewareSorter $sorter = null
    ) {
        $this->pipeline = $pipeline;
        $this->container = $container;
        $this->sorter = $sorter ?? new MiddlewareSorter();
    }

    public function install(string $extensionId, array $contributions): void
    {
        $middlewareContributions = [];
        $rawMiddlewares = [];

        foreach ($contributions as $item) {
            if ($item instanceof MiddlewareContribution) {
                $middlewareContributions[] = $item;
            } elseif ($item instanceof MiddlewareInterface) {
                $rawMiddlewares[] = $item;
            }
        }

        $sortedContributions = $this->sorter->sort($middlewareContributions);

        if ($this->pipeline === null) {
            $this->deferredContributions[$extensionId] = [$sortedContributions, $rawMiddlewares];
            unset($this->installedMiddlewares[$extensionId]);
            return;
        }

        $this->resolveExtensionMiddlewares($extensionId, $sortedContributions, $rawMiddlewares, true);
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedMiddlewares[$extensionId], $this->deferredContributions[$extensionId]);
    }

    public function getInstalledMiddlewares(): array
    {
        foreach ($this->deferredContributions as $extensionId => [$sortedContributions, $rawMiddlewares]) {
            if (!isset($this->installedMiddlewares[$extensionId])) {
                $this->resolveExtensionMiddlewares($extensionId, $sortedContributions, $rawMiddlewares, false);
            }
        }
        return $this->installedMiddlewares;
    }

    private function resolveExtensionMiddlewares(
        string $extensionId,
        array $sortedContributions,
        array $rawMiddlewares,
        bool $pipeToPipeline
    ): void {
        foreach ($sortedContributions as $item) {
            $serviceId = $item->getServiceId();
            $instance = null;
            $container = $this->container;
            if ($container !== null && $container->has($serviceId)) {
                $instance = $container->get($serviceId);
            } elseif ($container !== null && method_exists($container, 'make')) {
                try {
                    $instance = $container->make($serviceId);
                } catch (\Throwable) {
                    $instance = null;
                }
            } elseif (class_exists($serviceId)) {
                try {
                    $instance = new $serviceId();
                } catch (\Throwable) {
                    $instance = null;
                }
            }

            if ($instance instanceof MiddlewareInterface) {
                if ($pipeToPipeline && $this->pipeline !== null) {
                    $this->pipeline->pipe($instance);
                }
                $this->installedMiddlewares[$extensionId][] = $instance;
            }
        }

        foreach ($rawMiddlewares as $raw) {
            if ($pipeToPipeline && $this->pipeline !== null) {
                $this->pipeline->pipe($raw);
            }
            $this->installedMiddlewares[$extensionId][] = $raw;
        }
    }
}
