<?php

declare(strict_types=1);

namespace App\Http\Routing;

use App\View\TemplateEngine;
use Psr\Http\Message\ServerRequestInterface;

final class RequestMetadataEnricher
{
    public function enrich(array $route, ServerRequestInterface $request): ServerRequestInterface
    {
        $routeName = $route['name'] ?? null;
        $metadata = (array)($route['metadata'] ?? []);
        $navigation = $this->normalizeNavigation((array)($route['navigation'] ?? ($metadata['navigation'] ?? [])));
        $seoProfile = $metadata['seoProfile'] ?? null;
        $scope = $metadata['scope'] ?? 'web';

        $enrichedRequest = $request
            ->withAttribute('route_name', $routeName)
            ->withAttribute('route_metadata', $metadata)
            ->withAttribute('navigation', $navigation)
            ->withAttribute('scope', $scope);

        if ($seoProfile !== null) {
            $enrichedRequest = $enrichedRequest->withAttribute('seo_profile', $seoProfile);
        }

        $routeParams = [];
        $internalAttributes = [
            'route_name',
            'route_metadata',
            'navigation',
            'scope',
            'seo_profile',
            'idempotency_key',
            'client_ip',
            'user',
            'session',
        ];
        foreach ($request->getAttributes() as $attrKey => $attrVal) {
            if (!in_array($attrKey, $internalAttributes, true) && (is_string($attrVal) || is_numeric($attrVal))) {
                $routeParams[$attrKey] = (string)$attrVal;
            }
        }

        TemplateEngine::share([
            'currentRouteName' => $routeName,
            'currentRouteParams' => $routeParams,
            'routeParams' => $routeParams,
            'routeMetadata' => $metadata,
            'navigation' => $navigation,
            'seoProfile' => $seoProfile,
        ]);

        return $enrichedRequest;
    }

    public function normalizeNavigation(array $incoming = []): array
    {
        $default = [
            'home' => false,
            'search' => false,
            'create' => false,
            'notifications' => false,
            'profile' => false,
            'thread' => false,
        ];
        $merged = array_merge($default, $incoming);
        foreach ($merged as $k => $v) {
            $merged[$k] = (bool)$v;
        }
        return $merged;
    }
}
