<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Api\resources\CategoryResource;
use App\Api\resources\PostResource;
use App\Api\resources\ThreadResource;
use App\Api\resources\UserResource;
use App\Auth\Policies\CategoryPolicy;
use App\Auth\Policies\PostPolicy;
use App\Auth\Policies\ThreadPolicy;
use App\Auth\Policies\UserPolicy;
use App\Auth\Contracts\PermissionCheckerInterface;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Domain\Entities\Role;

class ApiResourcesAndPoliciesExhaustiveTest extends TestCase
{
    private function permissionChecker(): PermissionCheckerInterface
    {
        return new class () implements PermissionCheckerInterface {
            public function roleHasPermission(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\BackedEnum|string $permissionSlug): bool
            {
                $permissionSlug = $permissionSlug instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $permissionSlug->key() : ($permissionSlug instanceof \BackedEnum ? (string)$permissionSlug->value : $permissionSlug);
                if (in_array($roleId, [Role::ROLE_SUPER_ADMIN, Role::ROLE_ADMIN], true)) {
                    return true;
                }

                if ($roleId === Role::ROLE_MODERATOR) {
                    return in_array($permissionSlug, ['thread.edit_any', 'thread.delete_any', 'thread.lock'], true);
                }

                if ($roleId === Role::ROLE_MEMBER) {
                    return in_array($permissionSlug, ['thread.edit', 'thread.delete', 'post.edit', 'post.delete'], true);
                }

                return false;
            }
        };
    }

    public function testCategoryResourceFormatting(): void
    {
        $cat = new Category();
        $cat->id = 5;
        $cat->name = 'General Discussion';
        $cat->slug = 'general-discussion';
        $cat->description = 'Talk about anything';
        $cat->created_at = '2026-08-26 10:00:00';

        $data = CategoryResource::toArray($cat);
        $this->assertEquals('categories', $data['type']);
        $this->assertEquals('5', $data['id']);
        $this->assertEquals('General Discussion', $data['attributes']['name']);
        $this->assertEquals('general-discussion', $data['attributes']['slug']);

        $collection = CategoryResource::collection([$cat]);
        $this->assertCount(1, $collection);
        $this->assertEquals('categories', $collection[0]['type']);
    }

    public function testPostResourceFormatting(): void
    {
        $post = new Post();
        $post->id = 12;
        $post->thread_id = 3;
        $post->user_id = 4;
        $post->content = 'Hello world post';
        $post->created_at = '2026-08-26 10:30:00';

        $data = PostResource::toArray($post);
        $this->assertEquals(12, $data['id']);
        $this->assertEquals('Hello world post', $data['content']);

        $collection = PostResource::collection([$post]);
        $this->assertCount(1, $collection);
    }

    public function testThreadResourceFormatting(): void
    {
        $thread = new Thread();
        $thread->id = 3;
        $thread->category_id = 1;
        $thread->user_id = 4;
        $thread->title = 'Sample Thread';
        $thread->slug = 'sample-thread';

        $data = ThreadResource::toArray($thread);
        $this->assertEquals(3, $data['id']);
        $this->assertEquals('Sample Thread', $data['title']);

        $collection = ThreadResource::collection([$thread]);
        $this->assertCount(1, $collection);
    }

    public function testUserResourceFormatting(): void
    {
        $user = new User();
        $user->id = 4;
        $user->username = 'johndoe';
        $user->email = 'john@example.com';
        $user->role_id = Role::ROLE_MEMBER;

        $data = UserResource::toArray($user);
        $this->assertEquals(4, $data['id']);
        $this->assertEquals('johndoe', $data['username']);
        $this->assertArrayNotHasKey('password', $data);

        $collection = UserResource::collection([$user]);
        $this->assertCount(1, $collection);
    }

    public function testCategoryPolicyPermissions(): void
    {
        $policy = new CategoryPolicy($this->permissionChecker());
        $cat = new Category();

        $admin = new User();
        $admin->role_id = Role::ROLE_ADMIN;

        $user = new User();
        $user->role_id = Role::ROLE_MEMBER;

        $this->assertTrue($policy->create($admin, $cat));
        $this->assertTrue($policy->update($admin, $cat));
        $this->assertTrue($policy->delete($admin, $cat));

        $this->assertFalse($policy->create($user, $cat));
        $this->assertFalse($policy->update($user, $cat));
        $this->assertFalse($policy->delete($user, $cat));
    }

    public function testThreadPolicyPermissions(): void
    {
        $policy = new ThreadPolicy($this->permissionChecker());
        $thread = new Thread();
        $thread->user_id = 10;

        $author = new User();
        $author->id = 10;
        $author->role_id = Role::ROLE_MEMBER;

        $stranger = new User();
        $stranger->id = 20;
        $stranger->role_id = Role::ROLE_MEMBER;

        $mod = new User();
        $mod->id = 30;
        $mod->role_id = Role::ROLE_MODERATOR;

        $admin = new User();
        $admin->id = 40;
        $admin->role_id = Role::ROLE_ADMIN;

        $this->assertTrue($policy->update($author, $thread));
        $this->assertTrue($policy->update($mod, $thread));
        $this->assertTrue($policy->update($admin, $thread));
        $this->assertFalse($policy->update($stranger, $thread));

        $this->assertTrue($policy->delete($mod, $thread));
        $this->assertTrue($policy->delete($admin, $thread));
        $this->assertFalse($policy->delete($stranger, $thread));

        $this->assertTrue($policy->lock($mod, $thread));
        $this->assertTrue($policy->lock($admin, $thread));
        $this->assertFalse($policy->lock($stranger, $thread));
    }

    public function testUserPolicyPermissions(): void
    {
        $policy = new UserPolicy($this->permissionChecker());

        $admin = new User();
        $admin->id = 1;
        $admin->role_id = 1;

        $staff = new User();
        $staff->id = 2;
        $staff->role_id = 2;

        $member1 = new User();
        $member1->id = 10;
        $member1->role_id = 3;

        $member2 = new User();
        $member2->id = 11;
        $member2->role_id = 3;

        $this->assertTrue($policy->ban($admin, $member1));
        $this->assertTrue($policy->ban($staff, $member1));
        $this->assertFalse($policy->ban($admin, $admin));
        $this->assertFalse($policy->ban($staff, $admin));
        $this->assertFalse($policy->ban($member1, $member2));

        $this->assertTrue($policy->editProfile($member1, $member1));
        $this->assertTrue($policy->editProfile($admin, $member1));
        $this->assertFalse($policy->editProfile($member2, $member1));

        $this->assertTrue($policy->viewProfile($member1, $member2));
    }
}
