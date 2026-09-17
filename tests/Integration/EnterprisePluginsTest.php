<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\AiModeratorInterface;
use App\Application\Contracts\ChatbotNotifierInterface;
use App\Application\Contracts\RealtimeStreamProviderInterface;
use App\Application\Contracts\SimilarTopicFinderInterface;
use App\Application\Contracts\WebPushManagerInterface;
use App\Core\Container;
use App\Http\Controllers\Admin\AdminBotNotificationController;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\View\TemplateEngine;
use App\Http\Controllers\Api\V1\RealtimeStreamApiController;
use App\Http\Controllers\Api\V1\SimilarTopicApiController;
use App\Http\Controllers\Api\V1\WebPushApiController;
use App\Http\Psr7Request;
use App\Http\Router;
use App\Infrastructure\Services\DefaultAiModerator;
use App\Infrastructure\Services\DefaultChatbotNotifier;
use App\Infrastructure\Services\DefaultRealtimeStreamProvider;
use App\Infrastructure\Services\DefaultSimilarTopicFinder;
use App\Infrastructure\Services\DefaultWebPushManager;
use App\Navigation\SidebarBuilder;
use App\Navigation\SidebarConfig;
use App\Plugins\AiModeratorPlugin\AiModeratorPlugin;
use App\Plugins\DiscordTelegramNotifierPlugin\DiscordTelegramNotifierPlugin;
use App\Plugins\PluginManager;
use App\Plugins\RealtimeLiveStreamPlugin\RealtimeLiveStreamPlugin;
use App\Plugins\SimilarTopicDetectorPlugin\SimilarTopicDetectorPlugin;
use App\Plugins\WebPushPlugin\WebPushPlugin;
use PHPUnit\Framework\TestCase;

final class EnterprisePluginsTest extends TestCase
{
    private Container $container;
    private PluginManager $pluginManager;

    protected function setUp(): void
    {
        $this->container = new Container();
        Container::setInstance($this->container);

        $providers = \App\Core\FileLoader::load('config.providers');
        foreach ($providers as $providerClass) {
            $provider = new $providerClass($this->container);
            $provider->register();
            $provider->boot();
        }

        $this->pluginManager = new PluginManager($this->container);
        $this->pluginManager->loadPlugins();
        $this->pluginManager->bootPlugins();

        $this->container->singleton(PluginManager::class, function () {
            return $this->pluginManager;
        });
        $this->container->singleton(AiModeratorInterface::class, DefaultAiModerator::class);
        $this->container->singleton(SimilarTopicFinderInterface::class, DefaultSimilarTopicFinder::class);
        $this->container->singleton(ChatbotNotifierInterface::class, DefaultChatbotNotifier::class);
        $this->container->singleton(WebPushManagerInterface::class, DefaultWebPushManager::class);
        $this->container->singleton(RealtimeStreamProviderInterface::class, DefaultRealtimeStreamProvider::class);
        $this->container->singleton(\App\Application\Contracts\RichEditorManagerInterface::class, \App\Infrastructure\Services\DefaultRichEditorManager::class);
        $this->container->singleton(\App\Application\Contracts\DirectMessageManagerInterface::class, \App\Infrastructure\Services\DefaultDirectMessageManager::class);
    }

    protected function tearDown(): void
    {
        $this->pluginManager->reset();
        parent::tearDown();
    }

    public function testAiModeratorEvaluatesContentAccurately(): void
    {
        $moderator = new DefaultAiModerator();

        $cleanEval = $moderator->evaluateContent('Hello everyone, welcome to our clean forum discussion!');
        $this->assertFalse($cleanEval['is_flagged']);
        $this->assertLessThan(20.0, $cleanEval['spam_score']);
        $this->assertLessThan(20.0, $cleanEval['toxicity_score']);

        $spamContent = 'Buy cheap casino tokens now! Guaranteed profit telegram link https://spam1.com https://spam2.com https://spam3.com https://spam4.com';
        $spamEval = $moderator->evaluateContent($spamContent);
        $this->assertTrue($spamEval['is_flagged']);
        $this->assertGreaterThanOrEqual(70.0, $spamEval['spam_score']);
        $this->assertTrue($moderator->isSpam($spamContent));

        $toxicContent = 'You are a complete idiot and bastard, what a scam!';
        $toxicEval = $moderator->evaluateContent($toxicContent);
        $this->assertTrue($toxicEval['is_flagged']);
        $this->assertGreaterThanOrEqual(60.0, $toxicEval['toxicity_score']);
        $this->assertTrue($moderator->isToxic($toxicContent));
    }

    public function testSimilarTopicFinderCalculatesSimilarity(): void
    {
        $finder = new DefaultSimilarTopicFinder();

        $scoreExact = $finder->calculateSimilarity('How to setup Docker on Ubuntu', 'How to setup Docker on Ubuntu');
        $this->assertEquals(100.0, $scoreExact);

        $scoreHigh = $finder->calculateSimilarity('How to configure Docker on Ubuntu server', 'How to setup Docker on Ubuntu');
        $this->assertGreaterThan(50.0, $scoreHigh);

        $scoreLow = $finder->calculateSimilarity('Best chocolate cake recipe', 'PHP 8.3 strict types tutorial');
        $this->assertLessThan(30.0, $scoreLow);

        $controller = new SimilarTopicApiController($finder);
        $request = new Psr7Request('GET', route_path('api.v1.get.topics.similar') . '?title=Docker');
        $response = $controller->search($request);
        $this->assertEquals(200, $response->getStatusCode());
    }

    public function testChatbotNotifierConfigAndPayloadDispatch(): void
    {
        $notifier = new DefaultChatbotNotifier();

        $initialConfig = $notifier->getConfig();
        $this->assertIsArray($initialConfig);
        $this->assertArrayHasKey('discord_enabled', $initialConfig);
        $this->assertArrayHasKey('telegram_enabled', $initialConfig);

        $notifier->saveConfig([
            'discord_enabled' => true,
            'discord_webhook' => 'https://discord.com/api/webhooks/test/dummy',
            'telegram_enabled' => true,
            'telegram_bot_token' => '12345:TOKEN',
            'telegram_chat_id' => '-100999',
        ]);

        $updated = $notifier->getConfig();
        $this->assertTrue($updated['discord_enabled']);
        $this->assertEquals('https://discord.com/api/webhooks/test/dummy', $updated['discord_webhook']);

        $translator = new Translator();
        $controller = new AdminBotNotificationController(
            $notifier,
            new AdminResponder(new TemplateEngine(), $translator),
            $translator
        );
        $req = new Psr7Request('GET', route_path('admin.bot_notifications'), ['Accept' => 'application/json']);
        $resp = $controller->index($req);
        $this->assertEquals(200, $resp->getStatusCode());
    }

    public function testWebPushManagerManifestServiceWorkerAndSubscriptions(): void
    {
        $manager = new DefaultWebPushManager();

        $this->assertFalse($manager->isEnabled());
        $this->assertSame('', $manager->getPublicKey());

        $manifest = $manager->getManifest();
        $this->assertArrayHasKey('name', $manifest);
        $this->assertArrayHasKey('icons', $manifest);

        $swScript = $manager->getServiceWorkerScript();
        $this->assertStringContainsString('addEventListener', $swScript);
        $this->assertStringContainsString('push', $swScript);

        $controller = new WebPushApiController($manager);

        $manifestReq = new Psr7Request('GET', '/manifest.json');
        $manifestResp = $controller->manifest($manifestReq);
        $this->assertEquals(200, $manifestResp->getStatusCode());
        $this->assertStringContainsString('application/manifest+json', $manifestResp->getHeaderLine('Content-Type'));

        $swReq = new Psr7Request('GET', '/sw.js');
        $swResp = $controller->serviceWorker($swReq);
        $this->assertEquals(200, $swResp->getStatusCode());
        $this->assertStringContainsString('application/javascript', $swResp->getHeaderLine('Content-Type'));
    }

    public function testRealtimeStreamProviderAndEvents(): void
    {
        $stream = new DefaultRealtimeStreamProvider();

        $stream->recordTyping('thread_42', 101, 'Syrox');
        $typers = $stream->getActiveTypers('thread_42');
        $this->assertContains('Syrox', $typers);

        $stream->broadcastEvent('thread_42', 'new_post', ['post_id' => 999, 'content' => 'Hello World']);

        $controller = new RealtimeStreamApiController($stream);

        $eventsReq = new Psr7Request('GET', route_path('api.v1.get.realtime.events', ['channel' => 'thread_42']));
        $eventsResp = $controller->events($eventsReq, 'thread_42');
        $this->assertEquals(200, $eventsResp->getStatusCode());

        $streamReq = new Psr7Request('GET', route_path('api.v1.get.realtime.stream', ['channel' => 'thread_42']));
        $streamResp = $controller->stream($streamReq, 'thread_42');
        $this->assertEquals(200, $streamResp->getStatusCode());
        $this->assertEquals('text/event-stream', $streamResp->getHeaderLine('Content-Type'));
    }

    public function testEnterprisePluginDetachmentSuppressesRoutesAndSidebar(): void
    {
        $this->assertTrue(PluginManager::isPluginAttached('bot_notifier'));

        $sidebarBuilder = new SidebarBuilder();
        $sidebarAttached = $sidebarBuilder->renderNavigation();
        $this->assertStringContainsString('admin/bot-notifications', $sidebarAttached);

        $this->pluginManager->detachPlugin('bot_notifier');
        $this->assertFalse(PluginManager::isPluginAttached('bot_notifier'));

        $sidebarDetached = $sidebarBuilder->renderNavigation();
        $this->assertStringNotContainsString('admin/bot-notifications', $sidebarDetached);

        $router = new Router();
        \App\Core\FileLoader::load('routes.web', ['router' => $router]);
        $routes = $router->getRoutes();

        $registeredPaths = array_map(function ($r) {
            return $r['pattern'] ?? '';
        }, $routes);

        $this->assertNotContains(route_path('admin.bot_notifications'), $registeredPaths);
    }

    public function testSpaNavigationPluginLifecycleAndHooks(): void
    {
        $this->assertTrue(PluginManager::isPluginAttached('spa_navigation'));

        $rendered = \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('spa_scripts');
        $this->assertStringContainsString('turbo-drive', $rendered);

        $this->pluginManager->detachPlugin('spa_navigation');
        $this->assertFalse(PluginManager::isPluginAttached('spa_navigation'));

        $detachedRendered = \App\View\Theme\ThemeHookEngine::getInstance()->renderHook('spa_scripts');
        $this->assertEmpty($detachedRendered);
    }

    public function testRichEditorApiControllerEndpointsAndPreview(): void
    {
        $controller = new \App\Http\Controllers\Api\V1\RichEditorApiController();

        $emojiReq = new Psr7Request('GET', route_path('api.v1.get.emojis'));
        $emojiResp = $controller->emojis($emojiReq);
        $this->assertEquals(200, $emojiResp->getStatusCode());

        $mentionReq = new Psr7Request('GET', route_path('api.v1.get.users.mention_search') . '?q=admin');
        $mentionResp = $controller->mentionSearch($mentionReq);
        $this->assertEquals(200, $mentionResp->getStatusCode());

        $previewReq = new Psr7Request('POST', route_path('api.v1.post.markdown.preview'), [], json_encode(['content' => '# Hello World **bold** @admin']));
        $previewResp = $controller->preview($previewReq);
        $this->assertEquals(200, $previewResp->getStatusCode());
        $previewData = json_decode((string)$previewResp->getBody(), true);
        $this->assertStringContainsString('Hello World', $previewData['data']['html']);
        $this->assertStringContainsString('<strong>bold</strong>', $previewData['data']['html']);
        $this->assertStringContainsString('@admin', $previewData['data']['html']);

        $uploadReq = new Psr7Request('POST', route_path('api.v1.post.uploads'), [], json_encode(['image_base64' => 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==']));
        $uploadResp = $controller->upload($uploadReq);
        $this->assertEquals(201, $uploadResp->getStatusCode());
        $uploadData = json_decode((string)$uploadResp->getBody(), true);
        $this->assertArrayHasKey('data', $uploadData);
        $this->assertArrayHasKey('url', $uploadData['data']);
    }

    public function testDirectMessagePluginAndApiController(): void
    {
        $controller = new \App\Http\Controllers\Api\V1\DmChatApiController();

        $sendReq = (new Psr7Request('POST', route_path('api.v1.post.dm.send'), [], json_encode([
            'recipient_id' => 2,
            'content' => 'Hello from unit test DM!',
        ])))->withAttribute('auth_user_id', 1);

        $sendResp = $controller->send($sendReq);
        $this->assertEquals(201, $sendResp->getStatusCode());
        $sendData = json_decode((string)$sendResp->getBody(), true);
        $this->assertTrue($sendData['success']);
        $cId = (int)$sendData['data']['conversation_id'];

        $convReq = (new Psr7Request('GET', route_path('api.v1.get.dm.conversations')))->withAttribute('auth_user_id', 1);
        $convResp = $controller->conversations($convReq);
        $this->assertEquals(200, $convResp->getStatusCode());

        $msgReq = (new Psr7Request('GET', route_path('api.v1.get.dm.messages.id', ['id' => $cId])))->withAttribute('auth_user_id', 1);
        $msgResp = $controller->messages($msgReq, $cId);
        $this->assertEquals(200, $msgResp->getStatusCode());

        $readReq = (new Psr7Request('POST', route_path('api.v1.post.dm.read.id', ['id' => $cId])))->withAttribute('auth_user_id', 1);
        $readResp = $controller->read($readReq, $cId);
        $this->assertEquals(200, $readResp->getStatusCode());
    }

    public function testPollApiControllerAndLiveVoteTally(): void
    {
        $connection = new \App\Database\Connection();
        $em = new \App\Database\EntityManager($connection);

        $poll = new \App\Domain\Entities\Poll();
        $poll->thread_id = 1;
        $poll->question = 'Best PHP framework?';
        $em->save($poll);
        $pollId = (int)$poll->id;

        $opt1 = new \App\Domain\Entities\PollOption();
        $opt1->poll_id = $pollId;
        $opt1->option_text = 'Manux Framework';
        $em->save($opt1);
        $opt1Id = (int)$opt1->id;

        $opt2 = new \App\Domain\Entities\PollOption();
        $opt2->poll_id = $pollId;
        $opt2->option_text = 'Other';
        $em->save($opt2);
        $opt2Id = (int)$opt2->id;

        $pollRepo = new \App\Infrastructure\Persistence\EntityManagerPollRepository($em);
        $optRepo = new \App\Infrastructure\Persistence\EntityManagerPollOptionRepository($em);
        $voteRepo = new \App\Infrastructure\Persistence\EntityManagerVoteRepository($em);
        $controller = new \App\Http\Controllers\Api\V1\PollApiController($pollRepo, $optRepo, $voteRepo);

        $voteReq = (new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => $pollId]), [], json_encode(['option_id' => $opt1Id])))->withAttribute('auth_user_id', 10);
        $voteResp = $controller->vote($voteReq, $pollId);
        $this->assertEquals(200, $voteResp->getStatusCode());

        $duplicateVoteReq = (new Psr7Request('POST', route_path('api.v1.post.polls.id.vote', ['id' => $pollId]), [], json_encode(['option_id' => $opt2Id])))->withAttribute('auth_user_id', 10);
        $duplicateVoteResp = $controller->vote($duplicateVoteReq, $pollId);
        $this->assertEquals(400, $duplicateVoteResp->getStatusCode());

        $resultsReq = new Psr7Request('GET', route_path('api.v1.get.polls.id.results', ['id' => $pollId]));
        $resultsResp = $controller->results($resultsReq, $pollId);
        $this->assertEquals(200, $resultsResp->getStatusCode());
        $resultsData = json_decode((string)$resultsResp->getBody(), true);
        $this->assertArrayHasKey('poll', $resultsData['data']);
        $this->assertArrayHasKey('options', $resultsData['data']);
    }

    public function testPluginLinkAndUrlHelpersOmitWhenDetached(): void
    {
        $this->assertTrue(plugin_active('rich_editor'));
        $linkActive = plugin_link('rich_editor', 'forum.index', 'Forum Home', ['class' => 'test-link']);
        $this->assertStringContainsString('Forum Home', $linkActive);
        $this->assertStringContainsString('test-link', $linkActive);

        $this->pluginManager->detachPlugin('rich_editor');
        $this->assertFalse(plugin_active('rich_editor'));

        $linkInactive = plugin_link('rich_editor', 'forum.index', 'Forum Home', ['class' => 'test-link']);
        $this->assertEmpty($linkInactive);

        $urlInactive = plugin_url('rich_editor', 'forum.index');
        $this->assertNull($urlInactive);
    }
}
