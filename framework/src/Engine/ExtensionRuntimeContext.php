<?php

declare(strict_types=1);

namespace Framework\Engine;

use Framework\Contracts\Extension\RuntimeContext;
use Psr\Container\ContainerInterface;

final class ExtensionRuntimeContext implements RuntimeContext
{
    private ContainerInterface $container;
    private string $extensionId;
    private string $basePath;
    private string $environment;
    private bool $debug;

    public function __construct(
        ContainerInterface $container,
        string $extensionId,
        string $basePath,
        string $environment = 'production',
        bool $debug = false
    ) {
        $this->container = $container;
        $this->extensionId = $extensionId;
        $this->basePath = $basePath;
        $this->environment = $environment;
        $this->debug = $debug;
    }

    public function getExtensionId(): string
    {
        return $this->extensionId;
    }

    public function getBasePath(): string
    {
        return $this->basePath;
    }

    public function getEnvironment(): string
    {
        return $this->environment;
    }

    public function isDebug(): bool
    {
        return $this->debug;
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
