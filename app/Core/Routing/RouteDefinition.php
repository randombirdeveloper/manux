<?php

declare(strict_types=1);

namespace App\Core\Routing;

final class RouteDefinition
{
    public const POLICY_LOCALIZED_PUBLIC = 'localized_public';
    public const POLICY_STABLE_ADMIN = 'stable_admin';
    public const POLICY_STABLE_MACHINE = 'stable_machine';
    public const POLICY_SIGNED_BROWSER = 'signed_browser';

    private string $name;
    private RouteScope $scope;
    private array $methods;
    private mixed $callback;
    private ?string $path;
    private ?string $href;
    private ?string $prefixHref;
    private ?string $slug;
    private ?string $prefixSlug;
    private array $middlewares;
    private ?string $permission;
    private ?string $plugin;
    private bool $authenticated;
    private array $responses;
    private string $policyType;
    private array $navigation;

    public function __construct(
        string $name,
        mixed $callback,
        array $methods = ['GET'],
        RouteScope $scope = RouteScope::WEB,
        ?string $path = null,
        ?string $href = null,
        ?string $prefixHref = null,
        ?string $slug = null,
        ?string $prefixSlug = null,
        array $middlewares = [],
        \Framework\Contracts\Security\PermissionKeyInterface|\App\Domain\Enums\SystemCapability|\BackedEnum|string|null $permission = null,
        ?string $plugin = null,
        bool $authenticated = false,
        array $responses = [],
        ?string $policyType = null,
        array $navigation = []
    ) {
        $this->name = $name;
        $this->callback = $callback;
        $this->methods = array_values(array_map('strtoupper', $methods));
        $this->scope = $scope;
        $this->path = $path;
        $this->href = $href;
        $this->prefixHref = $prefixHref;
        $this->slug = $slug;
        $this->prefixSlug = $prefixSlug;
        $this->middlewares = $middlewares;
        $this->permission = $permission !== null && $permission !== ''
            ? (class_exists(\App\Security\PermissionRegistry::class)
                ? \App\Security\PermissionRegistry::getInstance()->normalize($permission)
                : ($permission instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $permission->key() : ($permission instanceof \BackedEnum ? (string)$permission->value : (string)$permission)))
            : null;
        $this->plugin = $plugin;
        $this->authenticated = $authenticated;
        $this->responses = $responses !== [] || $scope !== RouteScope::API
            ? $responses
            : ['success' => [200], 'errors' => [400, 404, 422]];

        $defaultNavigation = [
            'home' => false,
            'search' => false,
            'create' => false,
            'notifications' => false,
            'profile' => false,
            'thread' => false,
        ];
        $this->navigation = array_merge($defaultNavigation, array_intersect_key($navigation, $defaultNavigation));
        foreach ($this->navigation as $k => $v) {
            $this->navigation[$k] = (bool)$v;
        }

        $activeTargets = array_filter(
            ['home', 'search', 'create', 'notifications', 'profile'],
            fn (string $target): bool => $this->navigation[$target] === true
        );
        if (count($activeTargets) > 1) {
            throw new \InvalidArgumentException(
                sprintf("Route '%s' has multiple active navigation targets: %s", $name, implode(', ', $activeTargets))
            );
        }

        if ($policyType !== null && $policyType !== '') {
            $this->policyType = $policyType;
        } elseif ($scope === RouteScope::API) {
            $this->policyType = self::POLICY_STABLE_MACHINE;
        } elseif (str_starts_with($name, 'admin.') || str_starts_with((string)$prefixHref, 'routes.admin')) {
            $this->policyType = self::POLICY_STABLE_ADMIN;
        } elseif (str_contains($name, 'verify') || str_contains($name, 'reset') || str_contains($name, 'unsubscribe')) {
            $this->policyType = self::POLICY_SIGNED_BROWSER;
        } else {
            $this->policyType = self::POLICY_LOCALIZED_PUBLIC;
        }
    }

    public static function fromArray(array $data, ?RouteScope $defaultScope = null, ?string $defaultPlugin = null): self
    {
        $scopeStr = (string)($data['scope'] ?? ($defaultScope !== null ? $defaultScope->value : 'web'));
        $scope = $scopeStr === 'api' ? RouteScope::API : RouteScope::WEB;

        return new self(
            (string)($data['name'] ?? ''),
            $data['callback'] ?? null,
            (array)($data['methods'] ?? ['GET']),
            $scope,
            isset($data['path']) ? (string)$data['path'] : null,
            isset($data['href']) ? (string)$data['href'] : null,
            isset($data['prefix_href']) ? (string)$data['prefix_href'] : null,
            isset($data['slug']) ? (string)$data['slug'] : null,
            isset($data['prefix_slug']) ? (string)$data['prefix_slug'] : null,
            (array)($data['middlewares'] ?? []),
            isset($data['permission']) ? (string)$data['permission'] : null,
            isset($data['plugin']) ? (string)$data['plugin'] : $defaultPlugin,
            (bool)($data['authenticated'] ?? false),
            (array)($data['responses'] ?? []),
            isset($data['policy_type']) ? (string)$data['policy_type'] : null,
            (array)($data['navigation'] ?? [])
        );
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function getScope(): RouteScope
    {
        return $this->scope;
    }

    public function getMethods(): array
    {
        return $this->methods;
    }

    public function getCallback(): mixed
    {
        return $this->callback;
    }

    public function getPath(): ?string
    {
        return $this->path;
    }

    public function getHref(): ?string
    {
        return $this->href;
    }

    public function getPrefixHref(): ?string
    {
        return $this->prefixHref;
    }

    public function getSlug(): ?string
    {
        return $this->slug;
    }

    public function getPrefixSlug(): ?string
    {
        return $this->prefixSlug;
    }

    public function getMiddlewares(): array
    {
        return $this->middlewares;
    }

    public function getPermission(): ?string
    {
        return $this->permission;
    }

    public function getPlugin(): ?string
    {
        return $this->plugin;
    }

    public function isAuthenticated(): bool
    {
        return $this->authenticated;
    }

    public function getResponses(): array
    {
        return $this->responses;
    }

    public function getPolicyType(): string
    {
        return $this->policyType;
    }

    public function getNavigation(): array
    {
        return $this->navigation;
    }

    public function isNavigationTarget(string $target): bool
    {
        return !empty($this->navigation[$target]);
    }

    public function isThreadNavigation(): bool
    {
        return !empty($this->navigation['thread']);
    }

    public function toArray(): array
    {
        $arr = [
            'name' => $this->name,
            'scope' => $this->scope->value,
            'methods' => $this->methods,
            'callback' => $this->callback,
            'policy_type' => $this->policyType,
            'navigation' => $this->navigation,
        ];

        if ($this->scope === RouteScope::API) {
            $arr['path'] = $this->path ?? '';
            $arr['authenticated'] = $this->authenticated;
            $arr['permission'] = $this->permission;
            $arr['plugin'] = $this->plugin;
            $arr['responses'] = $this->responses;
        } else {
            $arr['href'] = $this->href ?? '';
            $arr['prefix_href'] = $this->prefixHref ?? '';
            $arr['slug'] = $this->slug ?? '';
            $arr['prefix_slug'] = $this->prefixSlug ?? '';
            $arr['middlewares'] = $this->middlewares;
            $arr['permission'] = $this->permission;
            $arr['plugin'] = $this->plugin;
        }

        return $arr;
    }
}
