<?php

declare(strict_types=1);

namespace Tests\Integration\Experience;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Category;
use App\Domain\Entities\User;
use App\Modules\Experience\Infrastructure\Persistence\Resource\CategoryResourceAdapter;
use App\Modules\Experience\Infrastructure\Persistence\Resource\NavigationResourceAdapter;
use App\Modules\Experience\Infrastructure\Persistence\Resource\SocialLinksResourceAdapter;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Application\Service\DesignPublishService;
use App\Modules\Experience\Application\Service\DesignResourcePublisher;
use App\Modules\Experience\Application\Service\DesignRollbackService;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseCategorySlugAliasRepository;
use App\Settings\SettingsSchemaManager;
use App\View\Shell\ForumShellPresets;
use PDO;
use PHPUnit\Framework\TestCase;

class ResourceAdaptersPublishRollbackTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private NavigationResourceAdapter $navAdapter;
    private SocialLinksResourceAdapter $socialAdapter;
    private CategoryResourceAdapter $categoryAdapter;
    private DesignPublishService $publishService;
    private DesignDraftService $draftService;
    private DesignRollbackService $rollbackService;
    private DatabaseCategorySlugAliasRepository $aliasRepo;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        Connection::setSharedInstance($this->connection);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();

        $this->em = new EntityManager($this->connection);
        $pdo = $this->connection->getPdo();

        $this->aliasRepo = new DatabaseCategorySlugAliasRepository($pdo);
        $this->navAdapter = new NavigationResourceAdapter($pdo);
        $this->socialAdapter = new SocialLinksResourceAdapter();
        $this->categoryAdapter = new CategoryResourceAdapter($this->aliasRepo, null, $pdo);

        $resourcePublisher = new DesignResourcePublisher(
            $this->navAdapter,
            $this->socialAdapter,
            $this->categoryAdapter
        );

        $this->draftService = new DesignDraftService($this->em);
        $this->publishService = new DesignPublishService(
            em: $this->em,
            draftService: $this->draftService,
            resourcePublisher: $resourcePublisher
        );
        $this->rollbackService = new DesignRollbackService(
            em: $this->em,
            draftService: $this->draftService
        );

        $admin = new User();
        $admin->username = 'admin';
        $admin->email = 'admin@example.com';
        $admin->password_hash = password_hash('secret', PASSWORD_DEFAULT);
        $admin->role_id = 1;
        $this->em->save($admin);
    }

    public function testNavigationAdapterPreservesEmptyMenu(): void
    {
        $pdo = $this->connection->getPdo();
        $mutations = [
            'header' => [],
            'sidebar' => [
                ['id' => 's_1', 'route' => 'forum.index', 'label' => 'Ana Sayfa', 'icon' => 'fa-home', 'order' => 1, 'is_active' => true, 'open_in_new_tab' => false],
            ],
        ];

        $res = $this->navAdapter->apply($pdo, 'default', 'default', 1, $mutations);
        $this->assertSame([], $res['after']['header']);
        $this->assertCount(1, $res['after']['sidebar']);

        $readBack = $this->navAdapter->read('default', 'default');
        $this->assertSame([], $readBack['header']);
        $this->assertCount(1, $readBack['sidebar']);
    }

    public function testSocialLinksAdapterPreservesEmptyLinks(): void
    {
        $pdo = $this->connection->getPdo();
        $mutations = [
            'links' => [],
        ];

        $res = $this->socialAdapter->apply($pdo, 'default', 'default', 1, $mutations);
        $this->assertSame([], $res['after']['links']);

        $readBack = $this->socialAdapter->read('default', 'default');
        $this->assertSame([], $readBack['links']);
    }

    public function testCategoryAdapterCreatesAliasOnSlugChange(): void
    {
        $pdo = $this->connection->getPdo();
        $cat = new Category();
        $cat->name = 'Oyun';
        $cat->slug = 'oyun-eski';
        $cat->is_active = true;
        $this->em->save($cat);
        $catId = (int)$cat->id;

        $mutations = [
            'categories' => [
                ['id' => $catId, 'name' => 'Oyun Dünyası', 'slug' => 'oyun-yeni', 'order_position' => 5],
            ],
        ];

        $this->categoryAdapter->apply($pdo, 'default', 'default', 1, $mutations);

        $catStmt = $pdo->prepare('SELECT slug FROM categories WHERE id = ?');
        $catStmt->execute([$catId]);
        $this->assertSame('oyun-yeni', $catStmt->fetchColumn());

        $this->assertSame($catId, $this->aliasRepo->findCategoryByAlias('oyun-eski'));
    }

    public function testAtomicPublishSavesResourceMutationsAndSnapshots(): void
    {
        $pdo = $this->connection->getPdo();
        $cat = new Category();
        $cat->name = 'Genel';
        $cat->slug = 'genel';
        $cat->is_active = true;
        $this->em->save($cat);
        $catId = (int)$cat->id;

        $draft = $this->draftService->getOrCreateDraft('default', 'default', 1);
        $draftId = (int)$draft['id'];
        $doc = ForumShellPresets::getClassicPreset('default')->toArray();

        $this->draftService->saveDraft($draftId, 1, [
            'documents' => ['shell' => $doc],
            'resource_mutations' => [
                'navigation' => [
                    'header' => [
                        ['id' => 'h_1', 'route' => 'forum.index', 'label' => 'Ev', 'icon' => 'fa-home', 'order' => 1, 'is_active' => true, 'open_in_new_tab' => false],
                    ],
                ],
                'social_links' => [
                    'links' => [
                        ['id' => 's_1', 'platform' => 'github', 'url' => 'https://github.com/myorg', 'sort_order' => 1, 'is_active' => true],
                    ],
                ],
                'category' => [
                    'categories' => [
                        ['id' => $catId, 'name' => 'Genel Forum', 'slug' => 'genel-forum'],
                    ],
                ],
            ],
        ], (int)$draft['draft_version']);

        $res = $this->publishService->publish($draftId, 1);
        $this->assertGreaterThan(0, $res['release_id']);
        $this->assertSame(2, $res['release_version']);

        $relStmt = $pdo->prepare('SELECT resource_mutations_json, rollback_snapshot_json FROM forum_design_releases WHERE id = ?');
        $relStmt->execute([$res['release_id']]);
        $row = $relStmt->fetch(PDO::FETCH_ASSOC);

        $this->assertNotEmpty($row['resource_mutations_json']);
        $this->assertNotEmpty($row['rollback_snapshot_json']);

        $savedMutations = json_decode((string)$row['resource_mutations_json'], true);
        $this->assertArrayHasKey('navigation', $savedMutations);
        $this->assertArrayHasKey('social_links', $savedMutations);
        $this->assertArrayHasKey('category', $savedMutations);

        $restoredDraft = $this->rollbackService->restoreDraftFromRelease((int)$res['release_id'], 1, true);
        $this->assertNotEmpty($restoredDraft['resource_mutations']);
        $this->assertSame('https://github.com/myorg', $restoredDraft['resource_mutations']['social_links']['links'][0]['url']);
    }
}
