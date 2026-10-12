<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\Category;
use App\Domain\Entities\SystemSetting;
use App\Domain\Entities\User;

class ProductionBootstrapSeeder extends Seeder
{
    public function __construct(
        private readonly ?string $adminUsername = null,
        private readonly ?string $adminEmail = null,
        private readonly ?string $adminPassword = null,
        private readonly ?string $siteName = null,
        private readonly ?string $siteUrl = null
    ) {
    }

    public function run(EntityManager $em): void
    {
        $rolePermissionSeeder = new RolePermissionSeeder();
        $roles = $rolePermissionSeeder->seedRoles($em);
        $permissions = $rolePermissionSeeder->seedPermissions($em);
        $rolePermissionSeeder->seedRolePermissions($em, $roles, $permissions);

        $superAdminRoleId = isset($roles['super_admin']) && is_object($roles['super_admin'])
            ? (int)$roles['super_admin']->id
            : 1;

        $this->seedSuperAdmin($em, $superAdminRoleId);
        $this->seedInitialSettings($em);
        (new ManuxCommunitySeeder())->run($em);
        (new CommunityTaxonomySeeder())->run($em);
        (new ResearchBlogSeeder())->run($em);
    }

    private function seedSuperAdmin(EntityManager $em, int $roleId): User
    {
        $existing = $em->getRepository(User::class)->findOneBy(['role_id' => $roleId]);
        if ($existing instanceof User) {
            return $existing;
        }

        $username = $this->adminUsername ?: ($_ENV['ADMIN_INITIAL_USERNAME'] ?? 'admin');
        $email = $this->adminEmail ?: ($_ENV['ADMIN_INITIAL_EMAIL'] ?? 'admin@forum.local');
        $password = $this->adminPassword ?: ($_ENV['ADMIN_INITIAL_PASSWORD'] ?? bin2hex(random_bytes(8)));

        $user = new User();
        $user->username = $username;
        $user->email = $email;
        $user->password_hash = password_hash($password, PASSWORD_BCRYPT);
        $user->role_id = $roleId;
        $user->status = 'active';
        $user->reputation = 100;
        $user->email_verified_at = date('Y-m-d H:i:s');
        $user->created_at = date('Y-m-d H:i:s');
        $user->updated_at = date('Y-m-d H:i:s');

        $em->persist($user);
        $em->flush();

        return $user;
    }

    private function seedDefaultCategory(EntityManager $em): void
    {
        $repo = $em->getRepository(Category::class);
        $count = $repo->count();
        if ($count > 0) {
            return;
        }

        $category = new Category();
        $category->name = 'General Discussion';
        $category->slug = 'general-discussion';
        $category->description = 'Welcome to the community! Introduce yourself and start discussions.';
        $category->is_active = true;
        $category->display_order = 1;
        $category->color = '#3b82f6';
        $category->icon = 'fa-comments';
        $category->created_at = date('Y-m-d H:i:s');
        $category->updated_at = date('Y-m-d H:i:s');

        $em->persist($category);
        $em->flush();
    }

    private function seedInitialSettings(EntityManager $em): void
    {
        $settings = [
            'site_name' => $this->siteName ?: ($_ENV['APP_NAME'] ?? 'Manux'),
            'site_url' => $this->siteUrl ?: ($_ENV['APP_URL'] ?? 'http://127.0.0.1:8000'),
            'registration_open' => '1',
            'threads_per_page' => '20',
            'posts_per_page' => '15',
            'theme' => 'default',
            'default_locale' => 'tr',
            'cache_driver' => 'file',
            'queue_driver' => 'file',
            'search_driver' => 'sql',
            'broadcasting_driver' => 'disabled',
            'installed_at' => date('Y-m-d H:i:s'),
        ];

        $repo = $em->getRepository(SystemSetting::class);

        foreach ($settings as $key => $value) {
            $existing = $repo->findOneBy(['key' => $key]);
            if ($existing instanceof SystemSetting) {
                continue;
            }

            $setting = new SystemSetting();
            $setting->key = $key;
            $setting->value = $value;
            $setting->created_at = date('Y-m-d H:i:s');
            $setting->updated_at = date('Y-m-d H:i:s');

            $em->persist($setting);
        }

        $em->flush();
    }
}
