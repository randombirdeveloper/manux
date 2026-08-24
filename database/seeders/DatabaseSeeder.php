<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Category;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Post;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;

class DatabaseSeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        // 1. Seed Roles
        $roleAdmin = new Role();
        $roleAdmin->name = 'Administrator';
        $roleAdmin->slug = 'admin';
        $roleAdmin->description = 'Full system control and moderation power';
        $em->persist($roleAdmin);

        $roleMember = new Role();
        $roleMember->name = 'Member';
        $roleMember->slug = 'member';
        $roleMember->description = 'Standard forum member';
        $em->persist($roleMember);

        $roleMod = new Role();
        $roleMod->name = 'Moderator';
        $roleMod->slug = 'moderator';
        $roleMod->description = 'Content moderation and category management';
        $em->persist($roleMod);

        $em->flush();

        // 2. Seed Permissions
        $permissions = [
            ['name' => 'Create Thread', 'slug' => 'thread.create'],
            ['name' => 'Edit Thread', 'slug' => 'thread.edit'],
            ['name' => 'Delete Thread', 'slug' => 'thread.delete'],
            ['name' => 'Lock Thread', 'slug' => 'thread.lock'],
            ['name' => 'Create Post', 'slug' => 'post.create'],
            ['name' => 'Edit Post', 'slug' => 'post.edit'],
            ['name' => 'Delete Post', 'slug' => 'post.delete'],
            ['name' => 'Admin Panel Access', 'slug' => 'admin.access'],
        ];

        $permEntities = [];
        foreach ($permissions as $p) {
            $perm = new Permission();
            $perm->name = $p['name'];
            $perm->slug = $p['slug'];
            $em->persist($perm);
            $permEntities[$p['slug']] = $perm;
        }

        $em->flush();

        // 3. Associate Permissions with Roles in role_permissions table
        foreach ($permEntities as $slug => $perm) {
            // Admin gets all permissions
            $rpAdmin = new RolePermission();
            $rpAdmin->role_id = $roleAdmin->id;
            $rpAdmin->permission_id = $perm->id;
            $em->persist($rpAdmin);

            // Member permissions
            if (in_array($slug, ['thread.create', 'post.create', 'post.edit'], true)) {
                $rpMember = new RolePermission();
                $rpMember->role_id = $roleMember->id;
                $rpMember->permission_id = $perm->id;
                $em->persist($rpMember);
            }

            // Moderator permissions
            if (in_array($slug, ['thread.create', 'thread.edit', 'thread.lock', 'post.create', 'post.edit', 'post.delete'], true)) {
                $rpMod = new RolePermission();
                $rpMod->role_id = $roleMod->id;
                $rpMod->permission_id = $perm->id;
                $em->persist($rpMod);
            }
        }

        $em->flush();

        // 4. Seed Admin User
        $admin = new User();
        $admin->username = 'admin';
        $admin->email = 'admin@forum.local';
        $admin->password_hash = password_hash('password123', PASSWORD_ARGON2ID);
        $admin->role_id = $roleAdmin->id;
        $em->persist($admin);

        // 5. Seed Sample Categories
        $cat1 = new Category();
        $cat1->name = 'General Discussion';
        $cat1->slug = 'general-discussion';
        $cat1->description = 'Talk about anything related to software engineering and technology.';
        $em->persist($cat1);

        $cat2 = new Category();
        $cat2->name = 'PHP Architecture';
        $cat2->slug = 'php-architecture';
        $cat2->description = 'DDD, CQRS, and enterprise design patterns in PHP.';
        $em->persist($cat2);

        $em->flush();

        // 6. Seed Sample Thread
        $thread = new Thread();
        $thread->category_id = $cat2->id;
        $thread->user_id = $admin->id;
        $thread->title = 'Enterprise Architecture with DDD in PHP 8.3+';
        $thread->slug = 'enterprise-architecture-with-ddd-in-php-83';
        $thread->views = 42;
        $em->persist($thread);

        $em->flush();

        // 7. Seed Sample Post
        $post = new Post();
        $post->thread_id = $thread->id;
        $post->user_id = $admin->id;
        $post->content = 'Welcome to the enterprise forum framework! This post demonstrates domain entities and ORM persistence.';
        $em->persist($post);

        // 8. Seed Tags & Badges
        $tag = new \App\Domain\Entities\Tag();
        $tag->name = 'DDD';
        $tag->slug = 'ddd';
        $tag->color = '#3b82f6';
        $em->persist($tag);

        $badge = new \App\Domain\Entities\Badge();
        $badge->name = 'Pioneer';
        $badge->description = 'Awarded to early platform contributors';
        $badge->min_reputation = 100;
        $em->persist($badge);

        $em->flush();
    }
}
