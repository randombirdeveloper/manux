<?php

declare(strict_types=1);

namespace Tests\Integration\Database;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Badge;
use App\Domain\Entities\Category;
use App\Domain\Entities\Conversation;
use App\Domain\Entities\DailyQuest;
use App\Domain\Entities\NotificationEntity;
use App\Domain\Entities\Permission;
use App\Domain\Entities\Post;
use App\Domain\Entities\ReputationShopItem;
use App\Domain\Entities\Role;
use App\Domain\Entities\RolePermission;
use App\Domain\Entities\Tag;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\GamificationSeeder;
use Database\Seeders\InteractionSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\ThreadPostSeeder;
use Database\Seeders\UserSeeder;
use PHPUnit\Framework\TestCase;

final class ModularSeedersTest extends TestCase
{
    private EntityManager $em;

    protected function setUp(): void
    {
        parent::setUp();
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $migrationRunner = new MigrationRunner($connection);
        $migrationRunner->runUp();
        $this->em = new EntityManager($connection);
    }

    public function testRolePermissionSeederPopulatesRolesAndPermissions(): void
    {
        $seeder = new RolePermissionSeeder();
        $roles = $seeder->seedRoles($this->em);
        $permissions = $seeder->seedPermissions($this->em);
        $seeder->seedRolePermissions($this->em, $roles, $permissions);

        $this->assertArrayHasKey('super_admin', $roles);
        $this->assertArrayHasKey('administrator', $roles);
        $this->assertArrayHasKey('moderator', $roles);
        $this->assertArrayHasKey('member', $roles);
        $this->assertNotEmpty($permissions);

        $persistedRoles = $this->em->findBy(Role::class, []);
        $persistedPermissions = $this->em->findBy(Permission::class, []);
        $persistedRolePerms = $this->em->findBy(RolePermission::class, []);

        $this->assertGreaterThanOrEqual(7, count($persistedRoles));
        $this->assertGreaterThanOrEqual(50, count($persistedPermissions));
        $this->assertNotEmpty($persistedRolePerms);
    }

    public function testUserSeederCreatesAdminAndTestUsers(): void
    {
        $rolePermissionSeeder = new RolePermissionSeeder();
        $roles = $rolePermissionSeeder->seedRoles($this->em);

        $userSeeder = new UserSeeder();
        $admin = $userSeeder->seedAdminUser($this->em, $roles);
        $testUsers = $userSeeder->seedTestUsers($this->em, $roles);

        $this->assertSame('admin', $admin->username);
        $this->assertNotEmpty($admin->password_hash);
        $this->assertArrayHasKey('moderator', $testUsers);
        $this->assertArrayHasKey('demo', $testUsers);
        $this->assertArrayHasKey('ahmet', $testUsers);

        $persistedUsers = $this->em->findBy(User::class, []);
        $this->assertGreaterThanOrEqual(4, count($persistedUsers));
    }

    public function testCategorySeederCreatesDefaultCategories(): void
    {
        $categorySeeder = new CategorySeeder();
        $categories = $categorySeeder->seedDefaultCategories($this->em);

        $this->assertArrayHasKey('general', $categories);
        $this->assertArrayHasKey('announcements', $categories);
        $this->assertArrayHasKey('tech', $categories);
        $this->assertArrayHasKey('help', $categories);

        $persistedCategories = $this->em->findBy(Category::class, []);
        $this->assertCount(4, $persistedCategories);
    }

    public function testGamificationSeederPopulatesBadgesTagsAndShop(): void
    {
        $seeder = new GamificationSeeder();
        $seeder->seedDefaultTagsAndBadges($this->em);
        $seeder->seedReputationStore($this->em);

        $tags = $this->em->findBy(Tag::class, []);
        $badges = $this->em->findBy(Badge::class, []);
        $quests = $this->em->findBy(DailyQuest::class, []);
        $shopItems = $this->em->findBy(ReputationShopItem::class, []);

        $this->assertNotEmpty($tags);
        $this->assertNotEmpty($badges);
        $this->assertNotEmpty($quests);
        $this->assertNotEmpty($shopItems);
    }

    public function testThreadPostSeederCreatesInitialThreadsAndPosts(): void
    {
        $roleSeeder = new RolePermissionSeeder();
        $roles = $roleSeeder->seedRoles($this->em);
        $userSeeder = new UserSeeder();
        $admin = $userSeeder->seedAdminUser($this->em, $roles);
        $testUsers = $userSeeder->seedTestUsers($this->em, $roles);
        $categorySeeder = new CategorySeeder();
        $categories = $categorySeeder->seedDefaultCategories($this->em);

        $threadPostSeeder = new ThreadPostSeeder();
        $threadPostSeeder->seedTestThreadsAndPosts($this->em, $admin, $testUsers, $categories);

        $threads = $this->em->findBy(Thread::class, []);
        $posts = $this->em->findBy(Post::class, []);

        $this->assertGreaterThanOrEqual(3, count($threads));
        $this->assertGreaterThanOrEqual(5, count($posts));
    }

    public function testInteractionSeederCreatesConversationsAndNotifications(): void
    {
        $roleSeeder = new RolePermissionSeeder();
        $roles = $roleSeeder->seedRoles($this->em);
        $userSeeder = new UserSeeder();
        $admin = $userSeeder->seedAdminUser($this->em, $roles);
        $testUsers = $userSeeder->seedTestUsers($this->em, $roles);

        $interactionSeeder = new InteractionSeeder();
        $interactionSeeder->seedTestConversations($this->em, $admin, $testUsers);
        $interactionSeeder->seedTestNotifications($this->em, $admin);

        $conversations = $this->em->findBy(Conversation::class, []);
        $notifications = $this->em->findBy(NotificationEntity::class, []);

        $this->assertNotEmpty($conversations);
        $this->assertNotEmpty($notifications);
    }

    public function testDatabaseSeederOrchestratesAllModularSeeders(): void
    {
        $seeder = new DatabaseSeeder();
        $seeder->run($this->em);

        $this->assertNotEmpty($this->em->findBy(Role::class, []));
        $this->assertNotEmpty($this->em->findBy(User::class, []));
        $this->assertNotEmpty($this->em->findBy(Category::class, []));
        $this->assertNotEmpty($this->em->findBy(Tag::class, []));
        $this->assertNotEmpty($this->em->findBy(Thread::class, []));
        $this->assertNotEmpty($this->em->findBy(Post::class, []));
        $this->assertNotEmpty($this->em->findBy(Conversation::class, []));
        $this->assertNotEmpty($this->em->findBy(NotificationEntity::class, []));
    }
}
