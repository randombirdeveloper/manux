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

    private array $tags = [];

    public function addContribution(ContributionEnvelope $contribution): void
    {
        $this->contributions[] = $contribution;
    }

    public function contribute(mixed $contribution): void
    {
        if ($contribution instanceof \Framework\Contracts\Extension\ContributionEnvelope) {
            $this->contributions[] = $contribution;
            return;
        }

        $kind = null;
        $key = '';
        if ($contribution instanceof \Framework\Contracts\Extension\RouteContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::ROUTE;
            $key = $contribution->getMethod() . ':' . $contribution->getPath() . ':' . $contribution->getScope();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\CommandContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::COMMAND;
            $key = $contribution->getName();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\MiddlewareContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::MIDDLEWARE;
            $key = $contribution->getAlias();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\AssetContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::ASSET;
            $key = $contribution->getHandle();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\PermissionContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::PERMISSION;
            $key = $contribution->getKey();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\ViewContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::VIEW;
            $key = $contribution->getNamespace();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\TranslationContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::TRANSLATION;
            $key = $contribution->getNamespace();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\NavigationContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::MENU;
            $key = $contribution->getId();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\SeoContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::SEO;
            $key = $contribution->getRoutePattern();
        } elseif ($contribution instanceof \Framework\Contracts\Extension\SitemapContribution) {
            $kind = \Framework\Contracts\Extension\ContributionKind::SITEMAP;
            $key = $contribution->getSection();
        }

        if ($kind !== null) {
            $this->contributions[] = new \Framework\Contracts\Extension\ContributionEnvelope(
                $this->extensionId,
                $kind,
                $key,
                100,
                $contribution
            );
        } else {
            $this->contributions[] = new \Framework\Contracts\Extension\ContributionEnvelope(
                $this->extensionId,
                \Framework\Contracts\Extension\ContributionKind::JOB,
                get_debug_type($contribution),
                100,
                $contribution
            );
        }
    }

    public function tag(string $serviceId, string $tagName): void
    {
        $this->tags[$tagName][] = $serviceId;
    }

    public function getTagged(string $tagName): array
    {
        return $this->tags[$tagName] ?? [];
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
