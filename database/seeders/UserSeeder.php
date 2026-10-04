<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;
use App\Domain\Entities\User;
use App\Exceptions\SeedConfigurationException;

class UserSeeder extends Seeder
{
    public function run(EntityManager $em): void
    {
        $rolePermissionSeeder = new RolePermissionSeeder();
        $roles = $rolePermissionSeeder->seedRoles($em);
        $this->seedAdminUser($em, $roles);
        $this->seedTestUsers($em, $roles);
    }

    public function seedAdminUser(EntityManager $em, array $roles): User
    {
        $adminUsername = (string)($_ENV['ADMIN_INITIAL_USERNAME'] ?? 'admin');
        $adminEmail = (string)($_ENV['ADMIN_INITIAL_EMAIL'] ?? 'admin@forum.local');
        $admin = $em->findOneBy(User::class, ['username' => $adminUsername])
            ?? $em->findOneBy(User::class, ['email' => $adminEmail]);

        $adminRole = $roles['super_admin'] ?? ($roles['administrator'] ?? null);
        if ($adminRole === null || $adminRole->id === null) {
            throw new SeedConfigurationException('seed.errors.admin_role_missing');
        }

        $roleId = (int)$adminRole->id;

        if ($admin === null) {
            $initialPassword = (string)($_ENV['ADMIN_INITIAL_PASSWORD'] ?? getenv('ADMIN_INITIAL_PASSWORD') ?: 'admin123');
            if (trim($initialPassword) === '') {
                $initialPassword = 'admin123';
            }
            $admin = new User();
            $admin->username = $adminUsername;
            $admin->email = $adminEmail;
            $admin->password_hash = password_hash($initialPassword, PASSWORD_ARGON2ID);
            $admin->role_id = $roleId;
            $admin->reputation = 100;
            $em->persist($admin);
            $em->flush();
        } elseif (($admin->role_id ?? 0) !== $roleId) {
            $admin->role_id = $roleId;
            $em->persist($admin);
            $em->flush();
        }

        return $admin;
    }

    public function seedTestUsers(EntityManager $em, array $roles): array
    {
        $usersData = [
            'moderator' => [
                'username' => 'moderator',
                'email' => 'moderator@forum.local',
                'role' => $roles['moderator'] ?? null,
                'reputation' => 50,
            ],
            'demo' => [
                'username' => 'demo',
                'email' => 'demo@forum.local',
                'role' => $roles['member'] ?? null,
                'reputation' => 20,
            ],
            'ahmet' => [
                'username' => 'ahmet_yilmaz',
                'email' => 'ahmet@forum.local',
                'role' => $roles['member'] ?? null,
                'reputation' => 15,
            ],
        ];

        $userEntities = [];
        foreach ($usersData as $key => $data) {
            $user = $em->findOneBy(User::class, ['username' => $data['username']]);
            if ($user === null) {
                $user = new User();
                $user->username = $data['username'];
                $user->email = $data['email'];
                $user->password_hash = password_hash('password123', PASSWORD_ARGON2ID);
                $user->role_id = $data['role']?->id ? (int)$data['role']->id : 4;
                $user->reputation = $data['reputation'];
                $em->persist($user);
            }
            $userEntities[$key] = $user;
        }
        $em->flush();
        return $userEntities;
    }
}
