<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Core\Container;
use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\ForumOverviewPlugin\Components\ForumOverviewComponent;
use App\Plugins\ForumOverviewPlugin\Controllers\AdminForumOverviewController;
use App\Plugins\ForumOverviewPlugin\Controllers\ForumOverviewPublicController;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewQuery;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSettings;
use App\Plugins\ForumOverviewPlugin\DTO\OverviewSnapshot;
use App\Plugins\ForumOverviewPlugin\ForumOverviewPluginServiceProvider;
use App\Plugins\ForumOverviewPlugin\ForumOverviewRegistrar;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewQueryPort;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Persistence\DatabaseOverviewSettingsRepository;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\DefaultOverviewAvatarProvider;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewCacheSubscriber;
use App\Plugins\ForumOverviewPlugin\Infrastructure\Services\OverviewDataService;
use App\Plugins\ForumOverviewPlugin\Migrations\CreateForumOverviewSettingsTable;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewAvatarProviderInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewQueryPortInterface;
use App\Plugins\ForumOverviewPlugin\Ports\OverviewSettingsRepositoryInterface;
use App\View\Components\ComponentRegistry;
use App\View\SlotRegistry;
use Framework\Engine\ExtensionRegistrationContext;
use Framework\Engine\ExtensionRuntimeContext;
use PDO;
use PHPUnit\Framework\TestCase;

final class ForumOverviewProviderBootTest extends TestCase
{
    private PDO $pdo;
    private Connection $connection;
    private Container $container;

    protected function setUp(): void
    {
        ForumOverviewRegistrar::detachServices();
        if (class_exists(\App\Cache\Cache::class)) {
            (new \App\Cache\Cache())->clear();
        }
        $this->container = new Container();
        Container::setInstance($this->container);

        $this->pdo = new PDO('sqlite::memory:');
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->connection = new Connection($this->pdo);

        $this->container->instance(Connection::class, $this->connection);

        (new \App\Database\MigrationRunner($this->connection))->runUp();
        (new CreateForumOverviewSettingsTable())->up($this->pdo);

        $this->seedTestData();
    }

    protected function tearDown(): void
    {
        ForumOverviewRegistrar::detachServices();
        ComponentRegistry::getInstance()->unregisterOwner('forum_overview');
        SlotRegistry::unregisterOwner('forum_overview');
        if (class_exists(\App\Cache\Cache::class)) {
            (new \App\Cache\Cache())->clear();
        }
    }

    private function seedTestData(): void
    {
        $now = date('Y-m-d H:i:s');
        $past = date('Y-m-d H:i:s', time() - 3600);

        $this->pdo->exec("INSERT OR IGNORE INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (1, 'default', 'Default Tenant', 'active', '{$now}', '{$now}')");
        $this->pdo->exec("INSERT OR IGNORE INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (2, 'other', 'Other Tenant', 'active', '{$now}', '{$now}')");

        $this->pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, reputation, is_active, created_at, updated_at) VALUES (1, 'alice', 'alice@ex.com', 'h', 2, 50, 1, '{$past}', '{$past}')");
        $this->pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, reputation, is_active, created_at, updated_at) VALUES (2, 'bob', 'bob@ex.com', 'h', 2, 120, 1, '{$now}', '{$now}')");

        $this->pdo->exec("INSERT OR IGNORE INTO tenant_memberships (tenant_id, user_id, role_id, status, created_at) VALUES (1, 1, 1, 'active', '{$now}')");
        $this->pdo->exec("INSERT OR IGNORE INTO tenant_memberships (tenant_id, user_id, role_id, status, created_at) VALUES (1, 2, 1, 'active', '{$now}')");

        $this->pdo->exec("INSERT INTO categories (id, name, slug, description, icon, tenant_id, is_active, created_at, updated_at) VALUES (1, 'General', 'general', 'Desc', 'fa-comments', 1, 1, '{$now}', '{$now}')");
        $this->pdo->exec("INSERT INTO categories (id, name, slug, description, icon, tenant_id, is_active, created_at, updated_at) VALUES (2, 'Tech', 'tech', 'Desc', 'fa-laptop', 1, 1, '{$now}', '{$now}')");

        $this->pdo->exec("INSERT INTO threads (id, title, slug, views, user_id, category_id, tenant_id, created_at, updated_at) VALUES (1, 'First Topic', 'first-topic', 15, 1, 1, 1, '{$past}', '{$past}')");
        $this->pdo->exec("INSERT INTO threads (id, title, slug, views, user_id, category_id, tenant_id, created_at, updated_at) VALUES (2, 'Second Topic', 'second-topic', 5, 2, 2, 1, '{$now}', '{$now}')");

        $this->pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, tenant_id, created_at, updated_at) VALUES (1, 1, 2, 'First reply', 1, '{$now}', '{$now}')");
    }

    public function testProviderBootFlowRegistersServicesAndComponentsWithoutAttachCall(): void
    {
        $provider = new ForumOverviewPluginServiceProvider();
        $pluginDir = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin';

        $regContext = new ExtensionRegistrationContext($this->container, 'forum_overview', $pluginDir);
        $provider->register($regContext);

        self::assertTrue($this->container->has(OverviewSettingsRepositoryInterface::class));
        self::assertTrue($this->container->has(OverviewQueryPortInterface::class));
        self::assertTrue($this->container->has(OverviewAvatarProviderInterface::class));
        self::assertTrue($this->container->has(OverviewCacheSubscriber::class));
        self::assertTrue($this->container->has(OverviewDataService::class));
        self::assertTrue($this->container->has(ForumOverviewComponent::class));
        self::assertTrue($this->container->has(AdminForumOverviewController::class));
        self::assertTrue($this->container->has(ForumOverviewPublicController::class));

        self::assertInstanceOf(DatabaseOverviewSettingsRepository::class, $this->container->get(OverviewSettingsRepositoryInterface::class));
        self::assertInstanceOf(DatabaseOverviewQueryPort::class, $this->container->get(OverviewQueryPortInterface::class));
        self::assertInstanceOf(DefaultOverviewAvatarProvider::class, $this->container->get(OverviewAvatarProviderInterface::class));
        self::assertInstanceOf(OverviewDataService::class, $this->container->get(OverviewDataService::class));

        $runtimeContext = new ExtensionRuntimeContext($this->container, 'forum_overview', $pluginDir, 'testing', true);
        $provider->boot($runtimeContext);

        self::assertTrue(ForumOverviewRegistrar::isAttached());
        self::assertTrue(ComponentRegistry::getInstance()->has('forum-overview'));
        self::assertInstanceOf(ForumOverviewComponent::class, ComponentRegistry::getInstance()->get('forum-overview'));

        self::assertTrue(SlotRegistry::hasSlot('layout.home.lead'));
        $publicController = $this->container->get(ForumOverviewPublicController::class);

        $request = new Psr7Request('GET', '/overview/fragment?tab=recent_topics', [], '', '1.1', ['tenant_id' => 'default']);
        $response = $publicController->fragment($request);

        self::assertSame(200, $response->getStatusCode());
        $body = (string)$response->getBody();
        self::assertStringContainsString('overview-item', $body);
        self::assertStringContainsString('First Topic', $body);
        self::assertStringContainsString('Second Topic', $body);

        $invalidRequest = new Psr7Request('GET', '/overview/fragment?tab=non_existent_tab', [], '', '1.1', ['tenant_id' => 'default']);
        $invalidResponse = $publicController->fragment($invalidRequest);
        self::assertSame(400, $invalidResponse->getStatusCode());

        ForumOverviewRegistrar::detachServices();
        self::assertFalse(ForumOverviewRegistrar::isAttached());

        $detachedResponse = $publicController->fragment($request);
        self::assertSame(404, $detachedResponse->getStatusCode());
    }

    public function testTenantAndRoleFiltersArePreserved(): void
    {
        $provider = new ForumOverviewPluginServiceProvider();
        $pluginDir = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin';

        $regContext = new ExtensionRegistrationContext($this->container, 'forum_overview', $pluginDir);
        $provider->register($regContext);

        $runtimeContext = new ExtensionRuntimeContext($this->container, 'forum_overview', $pluginDir, 'testing', true);
        $provider->boot($runtimeContext);

        $dataService = $this->container->get(OverviewDataService::class);

        $snapshotDefault = $dataService->getSnapshot('default', 1);
        $recentDefault = $snapshotDefault->get('recent_topics');
        self::assertCount(2, $recentDefault);

        $snapshotOther = $dataService->getSnapshot('other', 1);
        $recentOther = $snapshotOther->get('recent_topics');
        self::assertCount(0, $recentOther);
    }
}
