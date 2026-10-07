<?php

declare(strict_types=1);

namespace App\Http;

use App\Core\Container;
use Framework\Contracts\Extension\CompiledRuntimeSnapshot;
use Framework\Contracts\Extension\MiddlewareContribution;
use Framework\Engine\ContributionAggregator;
use Framework\Engine\Installer\MiddlewareSorter;
use Psr\Http\Server\MiddlewareInterface;
use RuntimeException;

final class PipelineFactory
{
    private Container $container;

    public function __construct(?Container $container = null)
    {
        $this->container = $container ?? Container::getInstance();
    }

    public function create(?array $middlewareClasses = null): Pipeline
    {
        $pipeline = new Pipeline();

        if ($middlewareClasses !== null) {
            foreach ($middlewareClasses as $item) {
                $resolved = $this->resolveMiddleware($item);
                $pipeline->pipe($resolved);
            }
            return $pipeline;
        }

        $contributed = $this->getContributedMiddlewares();
        foreach ($contributed as $middleware) {
            $pipeline->pipe($middleware);
        }

        return $pipeline;
    }

    private function getContributedMiddlewares(): array
    {
        if ($this->container->has(CompiledRuntimeSnapshot::class)) {
            $snapshot = $this->container->get(CompiledRuntimeSnapshot::class);
            if ($snapshot instanceof CompiledRuntimeSnapshot) {
                $pipelineContributions = $snapshot->getMiddlewarePipeline();
                $resolvedList = [];
                foreach ($pipelineContributions as $item) {
                    if ($item instanceof MiddlewareContribution) {
                        $resolvedList[] = $this->resolveMiddleware($item->getServiceId());
                    } elseif ($item instanceof MiddlewareInterface) {
                        $resolvedList[] = $item;
                    } elseif (is_string($item)) {
                        $resolvedList[] = $this->resolveMiddleware($item);
                    }
                }
                return $resolvedList;
            }
        }

        if (!$this->container->has(ContributionAggregator::class)) {
            return [];
        }

        $aggregator = $this->container->get(ContributionAggregator::class);
        $raw = $aggregator->getAllMiddlewares();
        if (empty($raw)) {
            return [];
        }

        $sorter = new MiddlewareSorter();
        $sorted = $sorter->sort($raw);

        $resolved = [];
        foreach ($sorted as $item) {
            if ($item instanceof MiddlewareContribution) {
                $resolved[] = $this->resolveMiddleware($item->getServiceId());
            } elseif ($item instanceof MiddlewareInterface) {
                $resolved[] = $item;
            } elseif (is_string($item)) {
                $resolved[] = $this->resolveMiddleware($item);
            }
        }

        return $resolved;
    }

    private function resolveMiddleware(string|object $middleware): MiddlewareInterface
    {
        if ($middleware instanceof MiddlewareInterface) {
            return $middleware;
        }

        if (!is_string($middleware)) {
            throw new RuntimeException('Invalid middleware type provided.');
        }

        if ($this->container->has($middleware)) {
            $instance = $this->container->get($middleware);
            if ($instance instanceof MiddlewareInterface) {
                return $instance;
            }
        }

        if (class_exists($middleware)) {
            $instance = new $middleware();
            if ($instance instanceof MiddlewareInterface) {
                return $instance;
            }
        }

        throw new RuntimeException("Cannot resolve middleware '{$middleware}' to MiddlewareInterface.");
    }
}
