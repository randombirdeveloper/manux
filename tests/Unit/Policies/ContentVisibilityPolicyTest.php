<?php

declare(strict_types=1);

namespace Tests\Unit\Policies;

use App\Domain\Enums\UserRole;
use App\Domain\Policies\ContentVisibilityPolicy;
use PHPUnit\Framework\TestCase;

final class ContentVisibilityPolicyTest extends TestCase
{
    private ContentVisibilityPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new ContentVisibilityPolicy();
    }

    public function testBannedUserCannotViewAnything(): void
    {
        self::assertFalse($this->policy->canView(10, UserRole::BANNED->value, 'thread', 1));
        self::assertFalse($this->policy->canView(10, UserRole::BANNED->value, 'blog', 1));
        self::assertFalse($this->policy->canView(10, UserRole::BANNED->value, 'guide', 1));
    }

    public function testTenantIsolation(): void
    {
        self::assertTrue($this->policy->canView(1, UserRole::MEMBER->value, 'thread', 1, 'tenant_a', ['tenant_id' => 'tenant_a']));
        self::assertFalse($this->policy->canView(1, UserRole::MEMBER->value, 'thread', 1, 'tenant_a', ['tenant_id' => 'tenant_b']));
    }

    public function testDeletedContentRequiresModerationRole(): void
    {
        self::assertFalse($this->policy->canView(1, UserRole::MEMBER->value, 'thread', 1, 'default', ['is_deleted' => 1]));
        self::assertTrue($this->policy->canView(1, UserRole::MODERATOR->value, 'thread', 1, 'default', ['is_deleted' => 1]));
        self::assertTrue($this->policy->canView(1, UserRole::ADMIN->value, 'thread', 1, 'default', ['is_deleted' => 1]));
        self::assertTrue($this->policy->canView(1, UserRole::SUPER_ADMIN->value, 'thread', 1, 'default', ['is_deleted' => 1]));
    }

    public function testDraftContentOnlyVisibleToAuthorOrMod(): void
    {
        self::assertFalse($this->policy->canView(2, UserRole::MEMBER->value, 'blog', 1, 'default', ['status' => 'draft', 'author_id' => 1]));
        self::assertTrue($this->policy->canView(1, UserRole::MEMBER->value, 'blog', 1, 'default', ['status' => 'draft', 'author_id' => 1]));
        self::assertTrue($this->policy->canView(3, UserRole::MODERATOR->value, 'blog', 1, 'default', ['status' => 'draft', 'author_id' => 1]));
    }

    public function testBlockedUserContentHidden(): void
    {
        self::assertFalse($this->policy->canView(1, UserRole::MEMBER->value, 'thread', 1, 'default', ['author_id' => 5, 'blocked_user_ids' => [5, 6]]));
        self::assertTrue($this->policy->canView(1, UserRole::MEMBER->value, 'thread', 1, 'default', ['author_id' => 7, 'blocked_user_ids' => [5, 6]]));
    }

    public function testFilterBatch(): void
    {
        $items = [
            ['id' => 1, 'content_type' => 'thread', 'tenant_id' => 'default', 'status' => 1],
            ['id' => 2, 'content_type' => 'thread', 'tenant_id' => 'tenant_x', 'status' => 1],
            ['id' => 3, 'content_type' => 'blog', 'tenant_id' => 'default', 'status' => 'draft', 'author_id' => 99],
            ['id' => 4, 'content_type' => 'blog', 'tenant_id' => 'default', 'status' => 'published', 'author_id' => 10],
        ];

        $filtered = $this->policy->filterBatch(10, UserRole::MEMBER->value, $items, 'default');
        self::assertCount(2, $filtered);
        self::assertSame(1, $filtered[0]['id']);
        self::assertSame(4, $filtered[1]['id']);
    }
}
