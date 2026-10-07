<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

use BackedEnum;
use Framework\Contracts\Security\PermissionKeyInterface;

final class RouteContribution
{
    private string $owner;
    private string $id;
    private array $methods;
    private string $path;
    private mixed $handler;
    private ?string $name;
    private string $scope;
    private string $authentication;
    private ?string $permission;
    private string $tenant;
    private string $csrf;
    private ?string $rateLimitProfile;
    private ?string $cacheProfile;
    private ?string $seoProfile;
    private array $assetHandles;
    private ?string $navigation;
    private array $middlewares;
    private array $parameterRules;
    private array $localizedMetadata;
    private array $responses;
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
        array $attributes = [],
        string $scope = 'web',
        string $authentication = 'public',
        PermissionKeyInterface|BackedEnum|string|null $permission = null,
        string $tenant = 'optional',
        string $csrf = 'enabled',
        ?string $rateLimitProfile = null,
        ?string $cacheProfile = null,
        ?string $seoProfile = null,
        array $assetHandles = [],
        ?string $navigation = null,
        array $responses = []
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
        $this->scope = $scope;
        $this->authentication = $authentication;
        $this->permission = $permission !== null && $permission !== ''
            ? ($permission instanceof PermissionKeyInterface ? $permission->key() : ($permission instanceof BackedEnum ? (string)$permission->value : (is_object($permission) && method_exists($permission, 'key') ? (string)$permission->key() : (string)$permission)))
            : null;
        $this->tenant = $tenant;
        $this->csrf = $csrf;
        $this->rateLimitProfile = $rateLimitProfile;
        $this->cacheProfile = $cacheProfile;
        $this->seoProfile = $seoProfile;
        $this->assetHandles = $assetHandles;
        $this->navigation = $navigation;
        $this->responses = $responses;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function withOwner(string $owner): self
    {
        $clone = clone $this;
        $clone->owner = $owner;
        return $clone;
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getMethods(): array
    {
        return $this->methods;
    }

    public function getMethod(): string
    {
        return $this->methods[0] ?? 'GET';
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getHandler(): mixed
    {
        return $this->handler;
    }

    public function getCallback(): mixed
    {
        return $this->handler;
    }

    public function getName(): ?string
    {
        return $this->name;
    }

    public function getScope(): string
    {
        return $this->scope;
    }

    public function getAuthentication(): string
    {
        return $this->authentication;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function getTenant(): string
    {
        return $this->tenant;
    }

    public function getCsrf(): string
    {
        return $this->csrf;
    }

    public function getRateLimitProfile(): ?string
    {
        return $this->rateLimitProfile;
    }

    public function getCacheProfile(): ?string
    {
        return $this->cacheProfile;
    }

    public function getSeoProfile(): ?string
    {
        return $this->seoProfile;
    }

    public function getAssetHandles(): array
    {
        return $this->assetHandles;
    }

    public function getNavigation(): ?string
    {
        return $this->navigation;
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

    public function getResponses(): array
    {
        return $this->responses;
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
            'handler' => is_string($this->handler) ? $this->handler : (is_array($this->handler) ? implode('@', $this->handler) : 'Closure'),
            'name' => $this->name,
            'scope' => $this->scope,
            'authentication' => $this->authentication,
            'permission' => $this->permission,
            'tenant' => $this->tenant,
            'csrf' => $this->csrf,
            'rateLimitProfile' => $this->rateLimitProfile,
            'cacheProfile' => $this->cacheProfile,
            'seoProfile' => $this->seoProfile,
            'assetHandles' => $this->assetHandles,
            'navigation' => $this->navigation,
            'middlewares' => $this->middlewares,
            'parameterRules' => $this->parameterRules,
            'localizedMetadata' => $this->localizedMetadata,
            'responses' => $this->responses,
            'attributes' => $this->attributes,
        ];
    }
}
