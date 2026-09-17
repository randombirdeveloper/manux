<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Exceptions\ValidationException;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Application\Service\DesignPublishService;
use App\View\Shell\ForumShellPresets;
use PHPUnit\Framework\TestCase;

class CategoryTreeManagementTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DesignDraftService $draftService;
    private DesignPublishService $publishService;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'password_hash' => 'hash', 'role_id' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);

        
        $this->em->tableUpsert('categories', ['id' => 1, 'name' => 'Category A', 'slug' => 'cat-a', 'parent_id' => null, 'order_position' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('categories', ['id' => 2, 'name' => 'Category B', 'slug' => 'cat-b', 'parent_id' => null, 'order_position' => 2, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('categories', ['id' => 3, 'name' => 'Category C', 'slug' => 'cat-c', 'parent_id' => 1, 'order_position' => 1, 'is_active' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $this->draftService = new DesignDraftService($this->em);
        $this->publishService = new DesignPublishService($this->em, $this->draftService);
    }

    public function testCategoryReorderingAndReparentingThroughPublish(): void
    {
        $draft = $this->draftService->getOrCreateDraft('default', 'default', 1);
        $draftId = (int)$draft['id'];

        
        $mutations = [
            ['id' => 1, 'parent_id' => null, 'order_position' => 2],
            ['id' => 2, 'parent_id' => null, 'order_position' => 1],
            ['id' => 3, 'parent_id' => 2, 'order_position' => 1],
        ];

        $this->draftService->saveDraft($draftId, 1, [
            'documents' => ['shell' => ForumShellPresets::getClassicPreset('default')->toArray()],
            'category_mutations' => $mutations,
        ], 1);

        $res = $this->publishService->publish($draftId, 1, null, 'Publish with category tree update');

        self::assertGreaterThanOrEqual(2, $res['category_tree_version']);

        
        $pdo = $this->em->getConnection()->getPdo();
        $cat3 = $pdo->query('SELECT parent_id, order_position FROM categories WHERE id = 3')->fetch(\PDO::FETCH_ASSOC);
        self::assertSame(2, (int)$cat3['parent_id']);

        
        $rev = $pdo->query('SELECT * FROM category_tree_revisions WHERE tenant_id = "default" ORDER BY id DESC LIMIT 1')->fetch(\PDO::FETCH_ASSOC);
        self::assertNotNull($rev);
        self::assertNotEmpty($rev['snapshot_before_json']);
        self::assertNotEmpty($rev['snapshot_after_json']);
    }

    public function testSelfParentingRejection(): void
    {
        $draft = $this->draftService->getOrCreateDraft('default', 'default', 1);
        $draftId = (int)$draft['id'];

        $mutations = [
            ['id' => 1, 'parent_id' => 1, 'order_position' => 1], 
        ];

        $this->draftService->saveDraft($draftId, 1, [
            'documents' => ['shell' => ForumShellPresets::getClassicPreset('default')->toArray()],
            'category_mutations' => $mutations,
        ], 1);

        $this->expectException(ValidationException::class);
        $this->publishService->publish($draftId, 1, null, 'Self parent attempt');
    }
}
