<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Auth\Gate;
use App\Domain\Entities\Category;
use App\Domain\Entities\Post;
use App\Domain\Entities\User;

class ExpandedPoliciesTest extends TestCase
{
    public function testPostPolicyRules(): void
    {
        $owner = new User();
        $owner->id = 10;
        $owner->role_id = 3; // member

        $stranger = new User();
        $stranger->id = 11;
        $stranger->role_id = 3;

        $mod = new User();
        $mod->id = 2;
        $mod->role_id = 2; // moderator

        $post = new Post();
        $post->user_id = 10;

        assert(Gate::allows($owner, 'update', $post) === true, 'Owner should be allowed to update post');
        assert(Gate::allows($stranger, 'update', $post) === false, 'Stranger should not be allowed to update post');
        assert(Gate::allows($mod, 'update', $post) === true, 'Moderator should be allowed to update post');
        assert(Gate::allows($stranger, 'report', $post) === true, 'Stranger should be allowed to report post');
        assert(Gate::allows($owner, 'report', $post) === false, 'Owner cannot report own post');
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

        assert(Gate::allows($admin, 'create', $category) === true, 'Admin can create category');
        assert(Gate::allows($member, 'create', $category) === false, 'Member cannot create category');

        assert(Gate::allows($admin, 'ban', $member) === true, 'Admin can ban member');
        assert(Gate::allows($member, 'ban', $admin) === false, 'Member cannot ban admin');
    }
}
