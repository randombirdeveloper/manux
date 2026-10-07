<?php

declare(strict_types=1);

namespace Tests\Integration\Discovery;

use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Modules\Discovery\Application\Service\FeedCandidateInterleaver;
use App\Modules\Discovery\Application\Service\FeedCursorService;
use App\Modules\Discovery\Application\Service\FeedExcerptService;
use App\Modules\Discovery\Application\Service\FeedPreferenceService;
use App\Modules\Discovery\Application\Service\FeedScoringEngine;
use App\Modules\Discovery\Application\Service\FeedSessionItemGenerator;
use App\Modules\Discovery\Application\Service\FeedSessionManager;
use App\Modules\Discovery\Application\Service\FeedSourceRegistry;
use App\Modules\Discovery\DiscoveryServiceProvider;
use App\Modules\Discovery\Infrastructure\Persistence\ForumFeedSource;
use App\Plugins\BlogPlugin\BlogPluginServiceProvider;
use App\Plugins\BlogPlugin\BlogServiceBinder;
use App\Plugins\BlogPlugin\Infrastructure\Persistence\BlogFeedSourceAdapter;
use Framework\Engine\ExtensionRegistrationContext;
use Framework\Engine\ExtensionRuntimeContext;
use PHPUnit\Framework\TestCase;

class FeedSourceRegistryIntegrationTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private Container $container;
    private ExtensionRegistrationContext $regContext;
    private ExtensionRuntimeContext $runContext;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        (new \App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration())->up($this->connection->getPdo());

        $this->em = new EntityManager($this->connection);
        $this->container = new Container();
        $this->container->singleton(Connection::class, fn () => $this->connection);
        $this->container->singleton(EntityManager::class, fn () => $this->em);
        $this->container->singleton(FeedCandidateInterleaver::class, fn () => new FeedCandidateInterleaver());
        $this->container->singleton(FeedExcerptService::class, fn () => new FeedExcerptService());
        $this->container->singleton(FeedCursorService::class, fn () => new FeedCursorService());
        $this->container->singleton(FeedScoringEngine::class, fn () => new FeedScoringEngine());
        $this->container->singleton(FeedPreferenceService::class, fn () => new FeedPreferenceService($this->em));

        $this->regContext = new ExtensionRegistrationContext($this->container, 'discovery', __DIR__);
        $this->runContext = new ExtensionRuntimeContext($this->container, 'discovery', __DIR__);

        $discoveryProvider = new DiscoveryServiceProvider();
        $discoveryProvider->register($this->regContext);

        BlogServiceBinder::bind($this->regContext);
    }

    public function testServiceProvidersRegisterSourcesIntoRegistry(): void
    {
        $discoveryProvider = new DiscoveryServiceProvider();
        $discoveryProvider->boot($this->runContext);

        $blogProvider = new BlogPluginServiceProvider();
        $blogProvider->boot($this->runContext);

        $registry = $this->container->get(FeedSourceRegistry::class);

        self::assertInstanceOf(FeedSourceRegistry::class, $registry);
        self::assertNotNull($registry->get('forum'));
        self::assertInstanceOf(ForumFeedSource::class, $registry->get('forum'));

        self::assertNotNull($registry->get('blog'));
        self::assertInstanceOf(BlogFeedSourceAdapter::class, $registry->get('blog'));

        $availableSources = $registry->getAvailableSources();
        self::assertArrayHasKey('forum', $availableSources);
    }

    public function testForumAndBlogFeedSourcesFetchExpectedCandidates(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, order_position, is_active, created_at, updated_at) VALUES (1, 1, 'General', 'general', 1, 1, '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (10, 1, 1, 1, 'Forum Topic 10', 'forum-topic-10', 'Forum Content 10', 25, '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (5, 'default', 1, 5, 5, 5, 'sample-post', 'published', 3, 'open', 50, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (5, 5, 1, 1, 'Approved Post Title', 'Post excerpt', 'Post body', 'approved', '{$now}', '{$now}')");

        $discoveryProvider = new DiscoveryServiceProvider();
        $discoveryProvider->boot($this->runContext);

        $blogProvider = new BlogPluginServiceProvider();
        $blogProvider->boot($this->runContext);

        $registry = $this->container->get(FeedSourceRegistry::class);

        $indexer = new \App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer($this->em);
        $indexer->ensureTopicFeatures('default');

        $forumSource = $registry->get('forum');
        $forumCandidates = $forumSource->fetchCandidates('default', 10);
        self::assertCount(1, $forumCandidates);
        self::assertSame('thread', $forumCandidates[0]['content_type']);
        self::assertSame(10, $forumCandidates[0]['thread_id']);

        $blogSource = $registry->get('blog');
        $blogCandidates = $blogSource->fetchCandidates('default', 10);
        self::assertCount(1, $blogCandidates);
        self::assertSame('blog', $blogCandidates[0]['content_type']);
        self::assertSame(5, $blogCandidates[0]['content_id']);
        self::assertSame('Approved Post Title', $blogCandidates[0]['title']);
    }

    public function testFeedSessionManagerAndItemGeneratorUseRegisteredSources(): void
    {
        $now = date('Y-m-d H:i:s');
        $pdo = $this->connection->getPdo();

        $pdo->exec("INSERT INTO categories (id, tenant_id, name, slug, order_position, is_active, created_at, updated_at) VALUES (1, 1, 'General', 'general', 1, 1, '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO threads (id, tenant_id, category_id, user_id, title, slug, content, views, created_at, updated_at) VALUES (1, 1, 1, 1, 'Topic One', 'topic-one', 'Content One', 10, '{$now}', '{$now}')");

        $pdo->exec("INSERT INTO blog_posts (id, tenant_id, author_id, current_revision_id, published_revision_id, live_revision_id, slug, status, reading_time, comment_status, view_count, created_at, updated_at, published_at) VALUES (1, 'default', 1, 1, 1, 1, 'blog-one', 'published', 2, 'open', 20, '{$now}', '{$now}', '{$now}')");
        $pdo->exec("INSERT INTO blog_post_revisions (id, post_id, revision_number, author_id, title, excerpt, content, status, created_at, updated_at) VALUES (1, 1, 1, 1, 'Blog One Approved', 'Excerpt 1', 'Content 1', 'approved', '{$now}', '{$now}')");

        $discoveryProvider = new DiscoveryServiceProvider();
        $discoveryProvider->boot($this->runContext);

        $blogProvider = new BlogPluginServiceProvider();
        $blogProvider->boot($this->runContext);

        $indexer = new \App\Modules\Discovery\Application\Service\FeedTopicFeatureIndexer($this->em);
        $indexer->ensureTopicFeatures('default');

        $sessionManager = $this->container->get(FeedSessionManager::class);
        $session = $sessionManager->getOrCreateSession('default', 1, null, 'all', 'for_you');

        $sessionManager->generateSessionItems($session, 10, 0);

        $items = $this->em->query('feed_session_items')->where('session_id', (string)$session['session_id'])->get();
        self::assertNotEmpty($items);

        $contentTypes = array_unique(array_column($items, 'content_type'));
        self::assertContains('thread', $contentTypes);
        self::assertContains('blog', $contentTypes);
    }
}
