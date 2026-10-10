<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\ContributionEnvelope;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\ServiceBinderInterface;
use Psr\Container\ContainerInterface;

final class ExtensionRegistrationContext implements RegistrationContext, ContainerInterface
{
    private ContainerInterface $container;
    private string $extensionId;
    private string $extensionBasePath;
    private array $contributions = [];
    private ?array $capabilities;

    public function __construct(
        ContainerInterface $container,
        string $extensionId,
        string $extensionBasePath,
        ?array $capabilities = null
    ) {
        $this->container = $container;
        $this->extensionId = $extensionId;
        $this->extensionBasePath = $extensionBasePath;
        $this->capabilities = $capabilities;
    }

    public function extensionId(): string
    {
        return $this->extensionId;
    }

    public function getExtensionId(): string
    {
        return $this->extensionId;
    }

    public function extensionBasePath(): string
    {
        return $this->extensionBasePath;
    }

    public function getBasePath(): string
    {
        return $this->extensionBasePath;
    }

    public function bind(string $abstract, mixed $concrete = null): void
    {
        if ($this->container instanceof ServiceBinderInterface) {
            $this->container->bind($abstract, $concrete);
        }
    }

    public function singleton(string $abstract, mixed $concrete = null): void
    {
        if ($this->container instanceof ServiceBinderInterface) {
            $this->container->singleton($abstract, $concrete);
        }
    }

    public function scoped(string $abstract, mixed $concrete = null): void
    {
        if ($this->container instanceof ServiceBinderInterface) {
            $this->container->scoped($abstract, $concrete);
        }
    }

    public function instance(string $abstract, mixed $instance): void
    {
        if ($this->container instanceof ServiceBinderInterface) {
            $this->container->instance($abstract, $instance);
        }
    }

    public function resourcePath(string $relativePath): string
    {
        return rtrim($this->extensionBasePath, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . ltrim($relativePath, '/\\');
    }

    public function requireCapability(string $capability): void
    {
        if ($this->capabilities !== null && !in_array($capability, $this->capabilities, true)) {
            throw new \RuntimeException(sprintf('Extension [%s] lacks required capability [%s].', $this->extensionId, $capability));
        }
    }

    public function addContribution(ContributionEnvelope $contribution): void
    {
        $this->contributions[] = $contribution;
    }

    public function getContributions(): array
    {
        return $this->contributions;
    }

    public function get(string $id): mixed
    {
        return $this->container->get($id);
    }

    public function has(string $id): bool
    {
        return $this->container->has($id);
    }
}
