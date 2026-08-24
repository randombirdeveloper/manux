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
            // Threads
            ['name' => 'View Threads', 'slug' => 'thread.view'],
            ['name' => 'Create Thread', 'slug' => 'thread.create'],
            ['name' => 'Edit Own Thread', 'slug' => 'thread.edit'],
            ['name' => 'Edit Any Thread', 'slug' => 'thread.edit_any'],
            ['name' => 'Delete Own Thread', 'slug' => 'thread.delete'],
            ['name' => 'Delete Any Thread', 'slug' => 'thread.delete_any'],
            ['name' => 'Lock Thread', 'slug' => 'thread.lock'],
            ['name' => 'Pin Sticky Thread', 'slug' => 'thread.pin'],

            // Posts
            ['name' => 'View Posts', 'slug' => 'post.view'],
            ['name' => 'Create Post', 'slug' => 'post.create'],
            ['name' => 'Edit Own Post', 'slug' => 'post.edit'],
            ['name' => 'Edit Any Post', 'slug' => 'post.edit_any'],
            ['name' => 'Delete Own Post', 'slug' => 'post.delete'],
            ['name' => 'Delete Any Post', 'slug' => 'post.delete_any'],

            // Categories
            ['name' => 'View Categories', 'slug' => 'category.view'],
            ['name' => 'Create Category', 'slug' => 'category.create'],
            ['name' => 'Edit Category', 'slug' => 'category.edit'],
            ['name' => 'Delete Category', 'slug' => 'category.delete'],

            // Members
            ['name' => 'View Members', 'slug' => 'member.view'],
            ['name' => 'Create Member', 'slug' => 'member.create'],
            ['name' => 'Edit Member', 'slug' => 'member.edit'],
            ['name' => 'Delete/Ban Member', 'slug' => 'member.delete'],
            ['name' => 'Change Member Role', 'slug' => 'member.edit_role'],

            // Roles
            ['name' => 'View Roles', 'slug' => 'role.view'],
            ['name' => 'Create Role', 'slug' => 'role.create'],
            ['name' => 'Edit Role', 'slug' => 'role.edit'],
            ['name' => 'Delete Role', 'slug' => 'role.delete'],

            // Themes & Plugins
            ['name' => 'View Themes', 'slug' => 'theme.view'],
            ['name' => 'Customize Theme', 'slug' => 'theme.customize'],
            ['name' => 'Install Theme', 'slug' => 'theme.install'],
            ['name' => 'View Plugins', 'slug' => 'plugin.view'],
            ['name' => 'Manage Plugins', 'slug' => 'plugin.manage'],

            // Languages
            ['name' => 'View Languages', 'slug' => 'language.view'],
            ['name' => 'Edit Languages', 'slug' => 'language.edit'],

            // PM & Moderation
            ['name' => 'Send Private Message', 'slug' => 'pm.send'],
            ['name' => 'Audit Private Messages', 'slug' => 'pm.view_all'],
            ['name' => 'View Moderation Queue', 'slug' => 'moderation.view'],
            ['name' => 'Resolve Moderation Reports', 'slug' => 'moderation.act'],

            // Settings & System
            ['name' => 'View System Settings', 'slug' => 'settings.view'],
            ['name' => 'Edit System Settings', 'slug' => 'settings.edit'],
            ['name' => 'View Audit Logs', 'slug' => 'system.logs'],
            ['name' => 'Manage System Backups', 'slug' => 'system.backups'],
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
            if (in_array($slug, ['thread.view', 'thread.create', 'thread.edit', 'thread.delete', 'post.view', 'post.create', 'post.edit', 'post.delete', 'category.view', 'member.view', 'pm.send'], true)) {
                $rpMember = new RolePermission();
                $rpMember->role_id = $roleMember->id;
                $rpMember->permission_id = $perm->id;
                $em->persist($rpMember);
            }

            // Moderator permissions
            if (in_array($slug, ['thread.view', 'thread.create', 'thread.edit', 'thread.edit_any', 'thread.delete', 'thread.delete_any', 'thread.lock', 'thread.pin', 'post.view', 'post.create', 'post.edit', 'post.edit_any', 'post.delete', 'post.delete_any', 'category.view', 'member.view', 'moderation.view', 'moderation.act', 'pm.send'], true)) {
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
