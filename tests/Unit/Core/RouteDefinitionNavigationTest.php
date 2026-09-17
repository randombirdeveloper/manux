<?php

declare(strict_types=1);

namespace Tests\Unit\Core;

use App\Core\Routing\RouteDefinition;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

final class RouteDefinitionNavigationTest extends TestCase
{
    public function testRouteDefinitionWithValidNavigationTarget(): void
    {
        $route = new RouteDefinition(
            name: 'search.results',
            callback: ['SearchController', 'index'],
            methods: ['GET'],
            navigation: ['search' => true]
        );

        self::assertSame([
            'home' => false,
            'search' => true,
            'create' => false,
            'notifications' => false,
            'profile' => false,
            'thread' => false,
        ], $route->getNavigation());
        self::assertTrue($route->isNavigationTarget('search'));
        self::assertFalse($route->isNavigationTarget('home'));
        self::assertFalse($route->isThreadNavigation());
    }

    public function testRouteDefinitionWithHomeAndThreadNavigation(): void
    {
        $route = new RouteDefinition(
            name: 'threads.show',
            callback: ['ThreadController', 'show'],
            methods: ['GET'],
            navigation: ['home' => true, 'thread' => true]
        );

        self::assertSame([
            'home' => true,
            'search' => false,
            'create' => false,
            'notifications' => false,
            'profile' => false,
            'thread' => true,
        ], $route->getNavigation());
        self::assertTrue($route->isNavigationTarget('home'));
        self::assertTrue($route->isThreadNavigation());
        self::assertFalse($route->isNavigationTarget('search'));
    }

    public function testRouteDefinitionRejectsMultipleActiveNavigationTargets(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('has multiple active navigation targets');

        new RouteDefinition(
            name: 'conflict',
            callback: ['ConflictController', 'index'],
            methods: ['GET'],
            navigation: ['home' => true, 'search' => true]
        );
    }

    public function testRouteDefinitionSerializationAndDeserializationRoundtrip(): void
    {
        $original = new RouteDefinition(
            name: 'threads.show',
            callback: ['ThreadController', 'show'],
            methods: ['GET'],
            middlewares: ['auth'],
            navigation: ['home' => true, 'thread' => true]
        );

        $array = $original->toArray();
        self::assertArrayHasKey('navigation', $array);
        self::assertSame([
            'home' => true,
            'search' => false,
            'create' => false,
            'notifications' => false,
            'profile' => false,
            'thread' => true,
        ], $array['navigation']);

        $restored = RouteDefinition::fromArray($array);
        self::assertSame($original->getNavigation(), $restored->getNavigation());
        self::assertTrue($restored->isNavigationTarget('home'));
        self::assertTrue($restored->isThreadNavigation());
        self::assertSame('threads.show', $restored->getName());
    }
}
