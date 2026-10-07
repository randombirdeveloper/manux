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
    private PipelineInterface $pipeline;
    private ?ContainerInterface $container;
    private MiddlewareSorter $sorter;
    private array $installedMiddlewares = [];

    public function __construct(
        ?PipelineInterface $pipeline = null,
        ?ContainerInterface $container = null,
        ?MiddlewareSorter $sorter = null
    ) {
        $this->pipeline = $pipeline ?? new StandardPipeline();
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
                $this->pipeline->pipe($instance);
                $this->installedMiddlewares[$extensionId][] = $instance;
            }
        }

        foreach ($rawMiddlewares as $raw) {
            $this->pipeline->pipe($raw);
            $this->installedMiddlewares[$extensionId][] = $raw;
        }
    }

    public function uninstall(string $extensionId): void
    {
        unset($this->installedMiddlewares[$extensionId]);
    }

    public function getInstalledMiddlewares(): array
    {
        return $this->installedMiddlewares;
    }
}
