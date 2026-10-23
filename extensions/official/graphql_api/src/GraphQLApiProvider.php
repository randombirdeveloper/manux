<?php

declare(strict_types=1);

namespace Manux\Extension\GraphQLApi;

use App\Application\Contracts\GraphQLExecutorInterface;
use App\Core\Config;
use Framework\Contracts\Extension\ConfigContributorInterface;
use Framework\Contracts\Extension\ExtensionConfigSchemaInterface;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Contracts\Extension\RouteContribution;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Contracts\Extension\RuntimeContext;

final class GraphQLApiProvider implements
    ExtensionProviderInterface,
    RouteContributorInterface,
    ConfigContributorInterface,
    ExtensionConfigSchemaInterface
{
    public function register(RegistrationContext $context): void
    {
        $context->singleton(GraphQLExecutorInterface::class, SchemaGraphQLExecutor::class);
        $context->singleton(GraphQLController::class, function () use ($context) {
            $executor = $context->has(GraphQLExecutorInterface::class)
                ? $context->get(GraphQLExecutorInterface::class)
                : null;
            return new GraphQLController($executor);
        });
    }

    public function boot(RuntimeContext $context): void
    {
    }

    public function routes(): iterable
    {
        return [
            new RouteContribution(
                'graphql_api',
                'graphql.endpoint',
                ['POST'],
                '/graphql',
                [GraphQLController::class, 'handle']
            ),
        ];
    }

    public function configurations(): array
    {
        $cfg = class_exists(Config::class) ? Config::get('extensions.graphql_api') : null;
        return [
            'graphql_api' => is_array($cfg) ? $cfg : [
                'enabled' => true,
                'max_depth' => 12,
                'max_complexity' => 100,
                'introspection' => false,
            ],
        ];
    }

    public function getConfigSchema(): array
    {
        return [
            'enabled' => ['type' => 'boolean', 'default' => true, 'secret' => false],
            'max_depth' => ['type' => 'integer', 'default' => 12, 'secret' => false],
            'max_complexity' => ['type' => 'integer', 'default' => 100, 'secret' => false],
            'introspection' => ['type' => 'boolean', 'default' => false, 'secret' => false],
        ];
    }
}
