<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Database\EntityManager;
use App\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function __construct(
        private readonly RolePermissionSeeder $rolePermissionSeeder = new RolePermissionSeeder(),
        private readonly UserSeeder $userSeeder = new UserSeeder(),
        private readonly CategorySeeder $categorySeeder = new CategorySeeder(),
        private readonly GamificationSeeder $gamificationSeeder = new GamificationSeeder(),
        private readonly ThreadPostSeeder $threadPostSeeder = new ThreadPostSeeder(),
        private readonly InteractionSeeder $interactionSeeder = new InteractionSeeder(),
        private readonly CommunityTaxonomySeeder $communityTaxonomySeeder = new CommunityTaxonomySeeder(),
        private readonly ResearchBlogSeeder $researchBlogSeeder = new ResearchBlogSeeder()
    ) {
    }

    public function run(EntityManager $em): void
    {
        $roles = $this->rolePermissionSeeder->seedRoles($em);
        $permissions = $this->rolePermissionSeeder->seedPermissions($em);
        $this->rolePermissionSeeder->seedRolePermissions($em, $roles, $permissions);

        $adminUser = $this->userSeeder->seedAdminUser($em, $roles);
        $testUsers = $this->userSeeder->seedTestUsers($em, $roles);

        $categories = $this->categorySeeder->seedDefaultCategories($em);

        $this->gamificationSeeder->seedDefaultTagsAndBadges($em);
        $this->gamificationSeeder->seedReputationStore($em);

        $this->threadPostSeeder->seedTestThreadsAndPosts($em, $adminUser, $testUsers, $categories);

        $this->interactionSeeder->seedTestConversations($em, $adminUser, $testUsers);
        $this->interactionSeeder->seedTestNotifications($em, $adminUser);

        $this->communityTaxonomySeeder->run($em);
        $this->researchBlogSeeder->run($em);
    }
}
