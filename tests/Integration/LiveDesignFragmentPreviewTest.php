<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\LiveDesignApiController;
use App\Http\Psr7Request;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Application\Service\DesignPublishService;
use App\Modules\Experience\Application\Service\DesignRollbackService;
use App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\View\Components\ComponentContract;
use App\View\Components\ComponentRegistry;
use PHPUnit\Framework\TestCase;

class LiveDesignFragmentPreviewTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private LiveDesignApiController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'password_hash' => 'hash', 'role_id' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $draftService = new DesignDraftService($this->em);
        $publishService = new DesignPublishService($this->em, $draftService);
        $rollbackService = new DesignRollbackService($this->em, $draftService);
        $registry = ComponentRegistry::getInstance();
        $userRepo = app(UserRepositoryInterface::class);
        $catRepo = app(CategoryRepositoryInterface::class);

        $this->controller = new LiveDesignApiController(
            $draftService,
            $publishService,
            $rollbackService,
            $registry,
            $userRepo,
            $catRepo
        );
    }

    public function testComponentContractCapabilities(): void
    {
        $contract = new ComponentContract(
            name: 'test-widget',
            type: 'component',
            canSelect: true,
            canMove: true,
            canHide: true,
            canRemove: true,
            acceptsChildren: false,
            subItems: ['items']
        );

        $array = $contract->toArray();
        self::assertTrue($array['can_select']);
        self::assertTrue($array['can_move']);
        self::assertTrue($array['can_hide']);
        self::assertTrue($array['can_remove']);
        self::assertFalse($array['accepts_children']);
        self::assertSame(['items'], $array['sub_items']);
    }

    public function testPreviewFragmentEndpoint(): void
    {
        $payload = [
            'component' => 'custom-card',
            'node_id' => 'w_card_1',
            'props' => [
                'title' => 'Sample Card Title',
                'content' => 'Sample body content',
            ],
        ];

        $request = (new Psr7Request('POST', '/api/v1/forum-design/preview-fragment', [], json_encode($payload)))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('tenant_id', 'default');

        $response = $this->controller->previewFragment($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
        $data = $body['data'] ?? $body;
        self::assertSame('custom-card', $data['component']);
        self::assertSame('w_card_1', $data['node_id']);
        self::assertStringContainsString('Sample Card Title', $data['html']);
        self::assertStringContainsString('Sample body content', $data['html']);
    }

    public function testHeaderConfigNavOrder(): void
    {
        $headerConfig = new \App\View\Theme\HeaderConfig();
        $ref = new \ReflectionClass($headerConfig);
        $prop = $ref->getProperty('config');
        $prop->setValue($headerConfig, [
            'primary_nav' => [
                ['route' => 'forum.index', 'url' => '/forum'],
                ['route' => 'threads.index', 'url' => '/threads'],
                ['route' => 'categories.index', 'url' => '/categories'],
            ],
            'nav_order' => ['threads.index', 'forum.index', 'categories.index'],
        ]);

        $nav = $headerConfig->getPrimaryNav();
        self::assertSame('threads.index', $nav[0]['route']);
        self::assertSame('forum.index', $nav[1]['route']);
        self::assertSame('categories.index', $nav[2]['route']);
    }

    public function testCategoryListManualOrder(): void
    {
        $component = new \App\View\Components\Forum\CategoryListComponent();
        $editable = $component->getEditableProps();
        self::assertSame('sortable-list', $editable['manual_order']);
    }

    public function testPinnedThreadsComponentManualOrder(): void
    {
        $component = new \App\View\Components\Forum\PinnedThreadsComponent();
        $editable = $component->getEditableProps();
        self::assertSame('sortable-list', $editable['manual_order']);
    }
}
