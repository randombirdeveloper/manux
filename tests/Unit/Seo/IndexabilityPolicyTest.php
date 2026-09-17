<?php

declare(strict_types=1);

namespace Tests\Unit\Seo;

use App\Seo\IndexabilityPolicy;
use App\Seo\SeoPageContext;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\TestCase;

#[Group('seo')]
final class IndexabilityPolicyTest extends TestCase
{
    private IndexabilityPolicy $policy;

    protected function setUp(): void
    {
        $this->policy = new IndexabilityPolicy();
    }

    public function testPublicThreadIsIndexable(): void
    {
        $context = $this->makeContext('public', 'thread', 'threads.show', '/threads/42');
        $this->assertTrue($this->policy->isIndexable($context));
    }

    public function testPrivateContentIsNotIndexable(): void
    {
        $context = $this->makeContext('private', 'thread', 'threads.show', '/threads/42');
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testDraftIsNotIndexable(): void
    {
        $context = $this->makeContext('draft', 'thread', 'threads.show', '/threads/42');
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testModerationIsNotIndexable(): void
    {
        $context = $this->makeContext('moderation', 'thread', 'threads.show', '/threads/42');
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testSearchIsNotIndexable(): void
    {
        $context = $this->makeContext('public', 'search', 'search', route_path('search.results'));
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testLoginRouteIsNotIndexable(): void
    {
        $context = $this->makeContext('public', null, 'login', route_path('login.post'));
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testAdminPathIsNotIndexable(): void
    {
        $context = $this->makeContext('public', null, 'admin.dashboard', route_path('admin.dashboard'));
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testProfileWithEnoughPostsIsIndexable(): void
    {
        $entity = ['username' => 'testuser', 'post_count' => 10, 'is_public' => true];
        $context = $this->makeContext('public', 'profile', 'user.profile', '/u/testuser', $entity);
        $this->assertTrue($this->policy->isIndexable($context));
    }

    public function testProfileWithFewPostsIsNotIndexable(): void
    {
        $entity = ['username' => 'newbie', 'post_count' => 2, 'is_public' => true];
        $context = $this->makeContext('public', 'profile', 'user.profile', '/u/newbie', $entity);
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testPrivateProfileIsNotIndexable(): void
    {
        $entity = ['username' => 'hidden', 'post_count' => 100, 'is_public' => false];
        $context = $this->makeContext('public', 'profile', 'user.profile', '/u/hidden', $entity);
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testPublicCategoryIsSitemapEligible(): void
    {
        $context = $this->makeContext('public', 'category', 'categories.show', '/categories/5');
        $this->assertTrue($this->policy->isSitemapEligible($context));
    }

    public function testPaginatedPageIsNotSitemapEligible(): void
    {
        $context = new SeoPageContext(
            tenantId: 1,
            routeName: 'threads.show',
            locale: 'tr',
            page: 2,
            queryParams: ['page' => '2'],
            visibility: 'public',
            contentType: 'thread',
            entity: null,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: '/threads/42',
        );
        $this->assertFalse($this->policy->isSitemapEligible($context));
    }

    public function testSearchIsNotSitemapEligible(): void
    {
        $context = $this->makeContext('public', 'search', 'search', route_path('search.results'));
        $this->assertFalse($this->policy->isSitemapEligible($context));
    }

    public function testProfileIsNotSitemapEligible(): void
    {
        $entity = ['username' => 'testuser', 'post_count' => 100, 'is_public' => true];
        $context = $this->makeContext('public', 'profile', 'user.profile', '/u/testuser', $entity);
        $this->assertFalse($this->policy->isSitemapEligible($context));
    }

    public function testNotificationsPathIsNotIndexable(): void
    {
        $context = $this->makeContext('public', 'notification', 'notifications', route_path('notifications.index'));
        $this->assertFalse($this->policy->isIndexable($context));
    }

    public function testMessagesPathIsNotIndexable(): void
    {
        $context = $this->makeContext('public', null, 'messages', '/messages');
        $this->assertFalse($this->policy->isIndexable($context));
    }

    private function makeContext(
        string $visibility,
        ?string $contentType,
        string $routeName,
        string $path,
        mixed $entity = null
    ): SeoPageContext {
        return new SeoPageContext(
            tenantId: 1,
            routeName: $routeName,
            locale: 'tr',
            page: null,
            queryParams: [],
            visibility: $visibility,
            contentType: $contentType,
            entity: $entity,
            revision: null,
            baseUrl: 'https://forum.test',
            requestPath: $path,
        );
    }
}
