<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class RouteContribution
{
    private string $owner;
    private string $id;
    private array $methods;
    private string $path;
    private mixed $handler;
    private ?string $name;
    private array $middlewares;
    private array $parameterRules;
    private array $localizedMetadata;
    private array $attributes;

    public function __construct(
        string $owner,
        string $id,
        array $methods,
        string $path,
        mixed $handler,
        ?string $name = null,
        array $middlewares = [],
        array $parameterRules = [],
        array $localizedMetadata = [],
        array $attributes = []
    ) {
        $this->owner = $owner;
        $this->id = $id;
        $this->methods = array_values(array_unique(array_map('strtoupper', $methods)));
        $this->path = $path;
        $this->handler = $handler;
        $this->name = $name;
        $this->middlewares = $middlewares;
        $this->parameterRules = $parameterRules;
        $this->localizedMetadata = $localizedMetadata;
        $this->attributes = $attributes;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getMethods(): array
    {
        return $this->methods;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getHandler(): mixed
    {
        return $this->handler;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    public function getParameterRules(): array
    {
        return $this->parameterRules;
    }

    public function getLocalizedMetadata(): array
    {
        return $this->localizedMetadata;
    }

    public function getAttributes(): array
    {
        return $this->attributes;
    }

    public function toArray(): array
    {
        return [
            'owner' => $this->owner,
            'id' => $this->id,
            'methods' => $this->methods,
            'path' => $this->path,
            'handler' => $this->handler,
            'name' => $this->name,
            'middlewares' => $this->middlewares,
            'parameter_rules' => $this->parameterRules,
            'localized_metadata' => $this->localizedMetadata,
            'attributes' => $this->attributes,
        ];
    }
}
