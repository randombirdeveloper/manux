<?php

declare(strict_types=1);

namespace App\Adapters\Routing;

use App\Core\Routing\RouteDefinition;
use Framework\Contracts\Extension\RouteContribution;
use InvalidArgumentException;

final class RouteContributionMapper
{
    public function map(object $contribution, string $defaultOwner = ''): array
    {
        if ($contribution instanceof RouteContribution) {
            $owner = $contribution->getOwner() !== '' ? $contribution->getOwner() : $defaultOwner;
            $methods = $contribution->getMethods();
            $path = $contribution->getPath();
            $scope = $contribution->getScope();
            $auth = $contribution->getAuthentication();
            $csrf = $contribution->getCsrf();
            $attributes = $contribution->getAttributes();
            $isPublicMutation = !empty($attributes['publicMutation'])
                || !empty($attributes['public_mutation'])
                || in_array($path, [
                    '/api/v1/auth/register',
                    '/api/v1/auth/login',
                    '/api/v1/auth/forgot-password',
                    '/api/v1/auth/reset-password',
                    '/api/v1/auth/guest-nickname',
                    '/api/v1/telemetry/web-vitals',
                    '/api/v1/feed/events',
                ], true);

            if ($this->isMutation($methods)) {
                if ($auth === 'session' && $csrf === 'disabled') {
                    throw new InvalidArgumentException("Session mutation routes cannot have CSRF disabled: {$path}");
                }
                if ($auth === 'public' && $scope === 'api' && !$isPublicMutation) {
                    $auth = 'api';
                }
            }

            $metadata = array_merge($contribution->getLocalizedMetadata(), [
                'owner' => $owner,
                'scope' => $scope,
                'authentication' => $auth,
                'permission' => $contribution->getPermission(),
                'tenant' => $contribution->getTenant(),
                'csrf' => $csrf,
                'rateLimitProfile' => $contribution->getRateLimitProfile(),
                'cacheProfile' => $contribution->getCacheProfile(),
                'seoProfile' => $contribution->getSeoProfile(),
                'assetHandles' => $contribution->getAssetHandles(),
                'navigation' => $contribution->getNavigation(),
                'publicMutation' => $isPublicMutation,
            ]);

            return [
                'methods' => $methods,
                'path' => $path,
                'handler' => $contribution->getHandler(),
                'name' => $contribution->getName(),
                'explicitMiddlewares' => $contribution->getMiddlewares(),
                'metadata' => $metadata,
                'owner' => $owner,
            ];
        }

        if ($contribution instanceof RouteDefinition) {
            $methods = $contribution->getMethods();
            $path = $contribution->getPath() ?? '';
            $handler = $contribution->getCallback();
            $name = $contribution->getName();
            $explicitMiddlewares = $contribution->getMiddlewares();
            $scope = $contribution->getScope()->value;

            $isPublicMutation = in_array($path, [
                '/api/v1/auth/register',
                '/api/v1/auth/login',
                '/api/v1/auth/forgot-password',
                '/api/v1/auth/reset-password',
                '/api/v1/auth/guest-nickname',
                '/api/v1/telemetry/web-vitals',
                '/api/v1/feed/events',
            ], true);

            $auth = 'public';
            if ($contribution->isAuthenticated()) {
                $auth = $scope === 'api' ? 'api' : 'user';
            } elseif ($scope === 'api' && $this->isMutation($methods) && !$isPublicMutation) {
                $auth = 'api';
            }

            $csrf = $scope === 'api' ? 'disabled' : 'enabled';
            if ($auth === 'user' && $this->isMutation($methods) && $csrf === 'disabled') {
                throw new InvalidArgumentException("User session mutation route cannot have CSRF disabled: {$path}");
            }

            $metadata = [
                'name' => $name,
                'owner' => $defaultOwner,
                'scope' => $scope,
                'authentication' => $auth,
                'permission' => $contribution->getPermission(),
                'tenant' => 'optional',
                'csrf' => $csrf,
                'rateLimitProfile' => null,
                'cacheProfile' => null,
                'seoProfile' => null,
                'assetHandles' => [],
                'navigation' => $contribution->getNavigation(),
                'publicMutation' => $isPublicMutation,
            ];

            return [
                'methods' => $methods,
                'path' => $path,
                'handler' => $handler,
                'name' => $name,
                'explicitMiddlewares' => $explicitMiddlewares,
                'metadata' => $metadata,
                'owner' => $defaultOwner,
                'definition' => $contribution,
            ];
        }

        return [];
    }

    private function isMutation(array $methods): bool
    {
        foreach ($methods as $method) {
            if (in_array(strtoupper((string)$method), ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
                return true;
            }
        }

        return false;
    }
}
