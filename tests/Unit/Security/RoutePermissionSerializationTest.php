<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use App\Core\Routing\RouteDefinition;
use App\Core\Routing\RouteScope;
use App\Domain\Enums\SystemCapability;
use App\Plugins\BlogPlugin\BlogPermission;
use PHPUnit\Framework\TestCase;

final class RoutePermissionSerializationTest extends TestCase
{
    public function testRouteDefinitionSerializesSystemCapabilityToStringInArray(): void
    {
        $route = new RouteDefinition(
            name: 'api.threads.create',
            callback: 'ThreadApiController@create',
            methods: ['POST'],
            scope: RouteScope::API,
            path: '/api/v1/threads',
            permission: SystemCapability::THREAD_CREATE
        );

        $this->assertSame('thread.create', $route->getPermission());

        $serialized = $route->toArray();
        $this->assertIsArray($serialized);
        $this->assertArrayHasKey('permission', $serialized);
        $this->assertSame('thread.create', $serialized['permission']);

        $reconstructed = RouteDefinition::fromArray($serialized);
        $this->assertSame('thread.create', $reconstructed->getPermission());
        $this->assertSame($serialized, $reconstructed->toArray());
    }

    public function testRouteDefinitionSerializesPluginPermissionToStringInArray(): void
    {
        $route = new RouteDefinition(
            name: 'blog.posts.create',
            callback: 'BlogPostController@create',
            methods: ['POST'],
            scope: RouteScope::WEB,
            href: 'blog/new',
            permission: BlogPermission::CREATE,
            plugin: 'BlogPlugin'
        );

        $this->assertSame('blog.create', $route->getPermission());

        $serialized = $route->toArray();
        $this->assertIsArray($serialized);
        $this->assertArrayHasKey('permission', $serialized);
        $this->assertSame('blog.create', $serialized['permission']);

        $reconstructed = RouteDefinition::fromArray($serialized);
        $this->assertSame('blog.create', $reconstructed->getPermission());
        $this->assertSame($serialized, $reconstructed->toArray());
    }

    public function testLegacyAliasStringIsNormalizedInRouteDefinition(): void
    {
        $route = new RouteDefinition(
            name: 'admin.threads.list',
            callback: 'AdminThreadController@index',
            methods: ['GET'],
            scope: RouteScope::WEB,
            href: 'admin/topics',
            permission: 'admin.topics'
        );

        $this->assertSame('thread.manage', $route->getPermission());

        $serialized = $route->toArray();
        $this->assertSame('thread.manage', $serialized['permission']);
    }
}
