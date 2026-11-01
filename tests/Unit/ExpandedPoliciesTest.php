<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Auth\Gate;
use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\Policies\CategoryPolicy;
use App\Auth\Policies\PostPolicy;
use App\Auth\Policies\UserPolicy;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\User;

class ExpandedPoliciesTest extends TestCase
{
    protected function setUp(): void
    {
        $permissions = new class () implements PermissionCheckerInterface {
            public function roleHasPermission(int $roleId, \Framework\Contracts\Security\PermissionKeyInterface|\BackedEnum|string $permissionSlug): bool
            {
                $permissionSlug = $permissionSlug instanceof \Framework\Contracts\Security\PermissionKeyInterface ? $permissionSlug->key() : ($permissionSlug instanceof \BackedEnum ? (string)$permissionSlug->value : $permissionSlug);
                if ($roleId === 1) {
                    return true;
                }

                if ($roleId === 2) {
                    return in_array($permissionSlug, ['post.edit_any', 'post.delete_any'], true);
                }

                if ($roleId === 3) {
                    return in_array($permissionSlug, ['post.edit', 'post.delete'], true);
                }

                return false;
            }
        };
        Gate::definePolicy(Post::class, new PostPolicy($permissions));
        Gate::definePolicy(Category::class, new CategoryPolicy($permissions));
        Gate::definePolicy(User::class, new UserPolicy($permissions));
    }

    public function testPostPolicyRules(): void
    {
        $owner = new User();
        $owner->id = 10;
        $owner->role_id = 3;

        $stranger = new User();
        $stranger->id = 11;
        $stranger->role_id = 3;

        $mod = new User();
        $mod->id = 2;
        $mod->role_id = 2;

        $post = new Post();
        $post->user_id = 10;

        $this->assertTrue(Gate::allows($owner, 'update', $post) === true, 'Owner should be allowed to update post');
        $this->assertTrue(Gate::allows($stranger, 'update', $post) === false, 'Stranger should not be allowed to update post');
        $this->assertTrue(Gate::allows($mod, 'update', $post) === true, 'Moderator should be allowed to update post');
        $this->assertTrue(Gate::allows($stranger, 'report', $post) === true, 'Stranger should be allowed to report post');
        $this->assertTrue(Gate::allows($owner, 'report', $post) === false, 'Owner cannot report own post');
    }

    public function testCategoryAndUserPolicies(): void
    {
        $admin = new User();
        $admin->id = 1;
        $admin->role_id = 1;

        $member = new User();
        $member->id = 5;
        $member->role_id = 3;

        $category = new Category();

        $this->assertTrue(Gate::allows($admin, 'create', $category) === true, 'Admin can create category');
        $this->assertTrue(Gate::allows($member, 'create', $category) === false, 'Member cannot create category');

        $this->assertTrue(Gate::allows($admin, 'ban', $member) === true, 'Admin can ban member');
        $this->assertTrue(Gate::allows($member, 'ban', $admin) === false, 'Member cannot ban admin');
    }
}
