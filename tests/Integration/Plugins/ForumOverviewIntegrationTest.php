<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Database\Connection;
use App\Http\Psr7Request;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Plugins\ForumOverviewPlugin\Components\ForumOverviewComponent;
use App\Plugins\ForumOverviewPlugin\Controllers\AdminForumOverviewController;
use App\Plugins\ForumOverviewPlugin\Controllers\ForumOverviewPublicController;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewBlock;
use App\Plugins\ForumOverviewPlugin\Enums\OverviewLayoutMode;
use App\Plugins\ForumOverviewPlugin\ForumOverviewPlugin;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewQueryPort;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewSettingsRepository;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\DefaultOverviewAvatarProvider;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewCacheSubscriber;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use App\Plugins\PluginManager;
use App\View\Components\ComponentRegistry;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\SlotRegistry;
use App\View\TemplateEngine;
use PDO;
use PHPUnit\Framework\TestCase;

final class ForumOverviewIntegrationTest extends TestCase
{
    private PDO $pdo;
    private Connection $connection;
    private DatabaseOverviewSettingsRepository $settingsRepo;
    private DatabaseOverviewQueryPort $queryPort;
    private OverviewDataService $dataService;

    protected function setUp(): void
    {
        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

        $this->connection = $this->createMock(Connection::class);
        $this->connection->method('getPdo')->willReturn($this->pdo);

        $this->setupSchema();
        $this->seedTestData();

        $this->settingsRepo = new DatabaseOverviewSettingsRepository($this->connection, $this->pdo);
        $this->queryPort = new DatabaseOverviewQueryPort($this->connection, $this->pdo);
        $this->dataService = new OverviewDataService(
            $this->settingsRepo,
            $this->queryPort,
            new DefaultOverviewAvatarProvider(),
            new OverviewCacheSubscriber()
        );

        \App\Core\Container::getInstance()->instance(OverviewDataService::class, $this->dataService);
    }

    protected function tearDown(): void
    {
        (new ForumOverviewPlugin())->detach();
        ComponentRegistry::getInstance()->unregisterOwner('forum_overview');
        SlotRegistry::unregisterOwner('forum_overview');
    }

    private function setupSchema(): void
    {
        (new CreateForumOverviewSettingsTable())->up($this->pdo);

        $this->pdo->exec('CREATE TABLE users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            username VARCHAR(100) NOT NULL,
            reputation INTEGER NOT NULL DEFAULT 0,
            is_active INTEGER NOT NULL DEFAULT 1,
            deleted_at DATETIME NULL,
            created_at DATETIME NOT NULL
        )');

        $this->pdo->exec('CREATE TABLE categories (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name VARCHAR(100) NOT NULL,
            slug VARCHAR(100) NOT NULL,
            icon VARCHAR(50) NULL,
            tenant_id INTEGER NULL,
            is_active INTEGER NOT NULL DEFAULT 1,
            deleted_at DATETIME NULL
        )');

        $this->pdo->exec('CREATE TABLE threads (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            title VARCHAR(255) NOT NULL,
            slug VARCHAR(255) NOT NULL,
            views INTEGER NOT NULL DEFAULT 0,
            user_id INTEGER NOT NULL,
            category_id INTEGER NOT NULL,
            tenant_id INTEGER NULL,
            is_private INTEGER NOT NULL DEFAULT 0,
            deleted_at DATETIME NULL,
            created_at DATETIME NOT NULL
        )');

        $this->pdo->exec('CREATE TABLE posts (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            thread_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            content TEXT NOT NULL,
            tenant_id INTEGER NULL,
            deleted_at DATETIME NULL,
            created_at DATETIME NOT NULL
        )');

        $this->pdo->exec('CREATE TABLE user_security_sessions (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INTEGER NOT NULL,
            last_seen_at DATETIME NOT NULL,
            revoked_at DATETIME NULL
        )');

        $this->pdo->exec('CREATE TABLE tenants (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            slug VARCHAR(100) NOT NULL UNIQUE,
            name VARCHAR(100) NOT NULL
        )');

        $this->pdo->exec('CREATE TABLE tenant_memberships (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            tenant_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            status VARCHAR(50) NOT NULL DEFAULT "active"
        )');
    }

    private function seedTestData(): void
    {
        $now = date('Y-m-d H:i:s');
        $past = date('Y-m-d H:i:s', time() - 3600);

        $this->pdo->exec("INSERT INTO tenants (id, slug, name) VALUES (1, 'default', 'Default Tenant')");
        $this->pdo->exec("INSERT INTO tenants (id, slug, name) VALUES (2, 'other', 'Other Tenant')");

        $this->pdo->exec("INSERT INTO users (id, username, reputation, is_active, created_at) VALUES (1, 'alice', 50, 1, '{$past}')");
        $this->pdo->exec("INSERT INTO users (id, username, reputation, is_active, created_at) VALUES (2, 'bob', 120, 1, '{$now}')");
        $this->pdo->exec("INSERT INTO users (id, username, reputation, is_active, deleted_at, created_at) VALUES (3, 'deleted_user', 10, 1, '{$past}', '{$now}')");

        $this->pdo->exec("INSERT INTO tenant_memberships (tenant_id, user_id, status) VALUES (1, 1, 'active')");
        $this->pdo->exec("INSERT INTO tenant_memberships (tenant_id, user_id, status) VALUES (1, 2, 'active')");

        $this->pdo->exec("INSERT INTO categories (id, name, slug, icon, tenant_id, is_active) VALUES (1, 'General', 'general', 'fa-comments', 1, 1)");
        $this->pdo->exec("INSERT INTO categories (id, name, slug, icon, tenant_id, is_active) VALUES (2, 'Tech', 'tech', 'fa-laptop', 1, 1)");
        $this->pdo->exec("INSERT INTO categories (id, name, slug, icon, tenant_id, is_active, deleted_at) VALUES (3, 'Archived', 'archived', 'fa-archive', 1, 0, '{$now}')");

        $this->pdo->exec("INSERT INTO threads (id, title, slug, views, user_id, category_id, tenant_id, created_at) VALUES (1, 'First Thread', 'first-thread', 150, 1, 1, 1, '{$past}')");
        $this->pdo->exec("INSERT INTO threads (id, title, slug, views, user_id, category_id, tenant_id, created_at) VALUES (2, 'Second Thread', 'second-thread', 50, 2, 2, 1, '{$now}')");
        $this->pdo->exec("INSERT INTO threads (id, title, slug, views, user_id, category_id, tenant_id, deleted_at, created_at) VALUES (3, 'Deleted Thread', 'deleted-thread', 5, 1, 1, 1, '{$now}', '{$past}')");
        $this->pdo->exec("INSERT INTO threads (id, title, slug, views, user_id, category_id, tenant_id, is_private, created_at) VALUES (4, 'Private Thread', 'private-thread', 25, 1, 1, 1, 1, '{$now}')");

        $this->pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, tenant_id, created_at) VALUES (1, 1, 2, '<p>This is a reply to the first thread</p>', 1, '{$now}')");
        $this->pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, tenant_id, created_at) VALUES (2, 1, 1, '<p>Another reply with <b>html</b> tags</p>', 1, '{$now}')");
        $this->pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, tenant_id, deleted_at, created_at) VALUES (3, 1, 1, '<p>Deleted reply</p>', 1, '{$now}', '{$past}')");

        $this->pdo->exec("INSERT INTO user_security_sessions (user_id, last_seen_at, revoked_at) VALUES (1, '{$now}', NULL)");
    }

    public function testMigrationIdempotencyAndSettingsCrud(): void
    {
        (new CreateForumOverviewSettingsTable())->up($this->pdo);

        $initial = $this->settingsRepo->get('default');
        self::assertSame(OverviewLayoutMode::Tabs, $initial->mode);

        $custom = new OverviewSettings(
            mode: OverviewLayoutMode::Columns,
            autoHomePlacement: false,
            leftBlocks: ['recent_topics'],
            rightBlocks: ['forum_totals']
        );
        $this->settingsRepo->save('default', $custom);

        $loaded = $this->settingsRepo->get('default');
        self::assertSame(OverviewLayoutMode::Columns, $loaded->mode);
        self::assertFalse($loaded->autoHomePlacement);
        self::assertSame(['recent_topics'], $loaded->leftBlocks);
        self::assertSame(['forum_totals'], $loaded->rightBlocks);

        $this->settingsRepo->reset('default');
        $afterReset = $this->settingsRepo->get('default');
        self::assertSame(OverviewLayoutMode::Tabs, $afterReset->mode);
        self::assertTrue($afterReset->autoHomePlacement);
    }

    public function testAllNineQueryBlocksReturnExpectedData(): void
    {
        $query = new OverviewQuery(
            tenantKey: 'default',
            visitorRoleId: 1,
            blocks: OverviewBlock::allValues()
        );

        $snapshot = $this->queryPort->fetch($query);

        $recentTopics = $snapshot->get('recent_topics');
        self::assertCount(2, $recentTopics);
        self::assertSame('Second Thread', $recentTopics[0]['title']);
        self::assertSame('First Thread', $recentTopics[1]['title']);
        self::assertSame(2, (int)$recentTopics[1]['reply_count']);
        self::assertNotContains('Private Thread', array_column($recentTopics, 'title'));

        $recentReplies = $snapshot->get('recent_replies');
        self::assertCount(2, $recentReplies);
        self::assertSame('First Thread', $recentReplies[0]['thread_title']);
        self::assertStringNotContainsString('<p>', (string)$recentReplies[0]['excerpt']);

        $mostReplied = $snapshot->get('most_replied_topics');
        self::assertNotEmpty($mostReplied);
        self::assertSame('First Thread', $mostReplied[0]['title']);

        $mostViewed = $snapshot->get('most_viewed_topics');
        self::assertNotEmpty($mostViewed);
        self::assertSame('First Thread', $mostViewed[0]['title']);
        self::assertSame(150, (int)$mostViewed[0]['views']);

        $online = $snapshot->get('online_members');
        self::assertCount(1, $online);
        self::assertSame('alice', $online[0]['username']);

        $newMembers = $snapshot->get('new_members');
        self::assertCount(2, $newMembers);
        self::assertSame('bob', $newMembers[0]['username']);

        $topPosters = $snapshot->get('top_posters');
        self::assertNotEmpty($topPosters);

        $reputation = $snapshot->get('highest_reputation_members');
        self::assertNotEmpty($reputation);
        self::assertSame('bob', $reputation[0]['username']);

        $totals = $snapshot->get('forum_totals');
        self::assertSame(2, (int)$totals['total_topics']);
        self::assertSame(2, (int)$totals['total_posts']);
        self::assertSame(2, (int)$totals['total_members']);
        self::assertSame(1, (int)$totals['online_members_count']);
        self::assertNotNull($totals['latest_member']);
        self::assertSame('bob', $totals['latest_member']['username']);
    }

    public function testCategoryWhitelistFiltering(): void
    {
        $query = new OverviewQuery(
            tenantKey: 'default',
            visitorRoleId: 1,
            blocks: ['recent_topics'],
            categoryFilterMode: 'whitelist',
            categoryFilterIds: [2]
        );

        $snapshot = $this->queryPort->fetch($query);
        $topics = $snapshot->get('recent_topics');

        self::assertCount(1, $topics);
        self::assertSame('Second Thread', $topics[0]['title']);
    }

    public function testCategoryBlacklistFiltering(): void
    {
        $query = new OverviewQuery(
            tenantKey: 'default',
            visitorRoleId: 1,
            blocks: ['recent_topics'],
            categoryFilterMode: 'blacklist',
            categoryFilterIds: [1]
        );

        $snapshot = $this->queryPort->fetch($query);
        $topics = $snapshot->get('recent_topics');

        self::assertCount(1, $topics);
        self::assertSame('Second Thread', $topics[0]['title']);
    }

    public function testPluginAttachAndDetachLifecycle(): void
    {
        $plugin = new ForumOverviewPlugin();
        $plugin->attach();

        self::assertTrue(ForumOverviewPlugin::isAttached());
        self::assertTrue(ComponentRegistry::getInstance()->has('forum-overview'));
        self::assertTrue(SlotRegistry::hasSlot('layout.home.lead'));

        $plugin->detach();

        self::assertFalse(ForumOverviewPlugin::isAttached());
        self::assertFalse(ComponentRegistry::getInstance()->has('forum-overview'));
        self::assertFalse(SlotRegistry::hasSlot('layout.home.lead'));
    }

    public function testPageBuilderSuppressesLeadSlotWhenWidgetPresent(): void
    {
        $plugin = new ForumOverviewPlugin();
        $plugin->attach();

        $renderer = new PageBuilderRenderer();

        $layoutWithoutWidget = [
            'sections' => [
                [
                    'rows' => [
                        [
                            'columns' => [
                                [
                                    'components' => [
                                        ['name' => 'hero-banner', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $html = $renderer->render($layoutWithoutWidget, 'home', ['tenant_id' => 'default']);
        self::assertStringContainsString('overview-shell', $html);

        $layoutWithWidget = [
            'sections' => [
                [
                    'rows' => [
                        [
                            'columns' => [
                                [
                                    'components' => [
                                        ['name' => 'forum-overview', 'props' => []],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];

        $htmlWithWidget = $renderer->render($layoutWithWidget, 'home', ['tenant_id' => 'default']);
        $count = substr_count($htmlWithWidget, 'overview-shell');
        self::assertSame(1, $count);
    }

    public function testAdminControllerOperations(): void
    {
        $responder = new AdminResponder(new TemplateEngine(), new Translator('en', 'en'));
        $controller = new AdminForumOverviewController(
            $this->dataService,
            $responder,
            new Translator('en', 'en')
        );

        $request = new Psr7Request('GET', '/admin/plugins/forum-overview', [], '', '1.1', ['tenant_id' => 'default']);
        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('Forum Overview', (string)$response->getBody());

        $saveBody = (string)json_encode([
            'mode' => 'columns',
            'auto_home_placement' => '0',
            'left_blocks' => ['recent_topics'],
            'right_blocks' => ['forum_totals'],
        ]);
        $saveRequest = new Psr7Request('POST', '/admin/plugins/forum-overview', ['Content-Type' => 'application/json'], $saveBody, '1.1', [
            'tenant_id' => 'default',
        ]);
        $saveResponse = $controller->update($saveRequest);
        self::assertSame(302, $saveResponse->getStatusCode());

        $savedSettings = $this->dataService->getSettings('default');
        self::assertSame(OverviewLayoutMode::Columns, $savedSettings->mode);
        self::assertFalse($savedSettings->autoHomePlacement);

        $resetRequest = new Psr7Request('POST', '/admin/plugins/forum-overview/settings', [], '', '1.1', ['tenant_id' => 'default']);
        $resetResponse = $controller->reset($resetRequest);
        self::assertSame(302, $resetResponse->getStatusCode());

        $afterReset = $this->dataService->getSettings('default');
        self::assertSame(OverviewLayoutMode::Tabs, $afterReset->mode);
    }

    public function testPublicFragmentEndpoint(): void
    {
        $plugin = new ForumOverviewPlugin();
        $plugin->attach();

        $controller = new ForumOverviewPublicController($this->dataService);

        $request = new Psr7Request('GET', '/overview/fragment?tab=recent_topics', [], '', '1.1', ['tenant_id' => 'default']);
        $response = $controller->fragment($request);
        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('overview-block-container', (string)$response->getBody());
        self::assertStringContainsString('recent_topics', (string)$response->getBody());

        $invalidRequest = new Psr7Request('GET', '/overview/fragment?tab=non_existent_tab', [], '', '1.1', ['tenant_id' => 'default']);
        $invalidResponse = $controller->fragment($invalidRequest);
        self::assertSame(400, $invalidResponse->getStatusCode());
    }
}
