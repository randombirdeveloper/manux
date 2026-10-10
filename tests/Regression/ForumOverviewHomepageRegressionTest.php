<?php

declare(strict_types=1);

namespace Tests\Regression;

use App\Core\Container;
use App\Database\Connection;
use App\Modules\Experience\Infrastructure\Persistence\PageLayoutHomeDefinitions;
use App\Plugins\ForumOverviewPlugin\Components\ForumOverviewComponent;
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
use App\View\Components\Forum\LastTopicsComponent;
use App\View\PageBuilder\PageBuilderEngine;
use App\View\PageBuilder\PageBuilderRenderer;
use App\View\SlotRegistry;
use Framework\Engine\ExtensionRegistrationContext;
use Framework\Engine\ExtensionRuntimeContext;
use PDO;
use PHPUnit\Framework\TestCase;

final class ForumOverviewHomepageRegressionTest extends TestCase
{
    private PDO $pdo;
    private Connection $connection;
    private Container $container;

    protected function setUp(): void
    {
        ForumOverviewRegistrar::detachServices();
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
    }

    private function seedTestData(): void
    {
        $now = date('Y-m-d H:i:s');
        $past = date('Y-m-d H:i:s', time() - 3600);

        $this->pdo->exec("INSERT OR IGNORE INTO tenants (id, slug, name, status, created_at, updated_at) VALUES (1, 'default', 'Default Tenant', 'active', '{$now}', '{$now}')");
        $this->pdo->exec("INSERT INTO users (id, username, email, password_hash, role_id, reputation, is_active, created_at, updated_at) VALUES (1, 'alice', 'alice@ex.com', 'h', 2, 50, 1, '{$past}', '{$past}')");
        $this->pdo->exec("INSERT INTO categories (id, name, slug, description, icon, tenant_id, is_active, created_at, updated_at) VALUES (1, 'General', 'general', 'Desc', 'fa-comments', 1, 1, '{$now}', '{$now}')");
        $this->pdo->exec("INSERT INTO threads (id, title, slug, views, user_id, category_id, tenant_id, created_at, updated_at) VALUES (1, 'Home Test Topic', 'home-test-topic', 42, 1, 1, 1, '{$now}', '{$now}')");
        $this->pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, tenant_id, created_at, updated_at) VALUES (1, 1, 1, 'Topic post body', 1, '{$now}', '{$now}')");
    }

    public function testHomepageRendersOverviewShellWithoutLastTopicsFallbackAndOnlyOnce(): void
    {
        $provider = new ForumOverviewPluginServiceProvider();
        $pluginDir = dirname(__DIR__, 2) . '/app/Plugins/ForumOverviewPlugin';

        $regContext = new ExtensionRegistrationContext($this->container, 'forum_overview', $pluginDir);
        $provider->register($regContext);

        $runtimeContext = new ExtensionRuntimeContext($this->container, 'forum_overview', $pluginDir, 'testing', true);
        $provider->boot($runtimeContext);

        $registry = ComponentRegistry::getInstance();
        $registry->register(new LastTopicsComponent(), 'forum');

        $engine = new PageBuilderEngine($registry);
        $renderer = new PageBuilderRenderer($engine);

        $layoutData = PageLayoutHomeDefinitions::homeLayout(false);
        $html = $renderer->renderLayoutData($layoutData, 'home', ['tenant_id' => 'default'], null);

        self::assertStringContainsString('overview-shell', $html);
        self::assertStringContainsString('Home Test Topic', $html);

        self::assertStringNotContainsString('class=\'panel last-topics\'', $html);
        self::assertStringNotContainsString('class="panel last-topics"', $html);

        self::assertSame(1, substr_count($html, 'overview-shell'));
    }

    public function testHomepageFallsBackToLastTopicsWhenOverviewIsDisabled(): void
    {
        ForumOverviewRegistrar::detachServices();
        ComponentRegistry::getInstance()->unregisterOwner('forum_overview');

        $registry = ComponentRegistry::getInstance();
        $registry->register(new LastTopicsComponent(), 'forum');

        $engine = new PageBuilderEngine($registry);
        $renderer = new PageBuilderRenderer($engine);

        $layoutData = PageLayoutHomeDefinitions::homeLayout(false);
        $html = $renderer->renderLayoutData($layoutData, 'home', ['tenant_id' => 'default'], null);

        self::assertStringNotContainsString('overview-shell', $html);

        self::assertTrue(
            str_contains($html, 'last-topics') || str_contains($html, 'panel last-topics'),
            'Expected last-topics fallback when forum_overview is disabled.'
        );
    }
}
