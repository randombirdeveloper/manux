<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use App\Core\Isolation\CoreIsolationBoundary;
use App\Enums\ExternalListPlatform;
use App\Enums\IsolationLayer;
use App\Events\EventDispatcher;
use App\Events\Hook;
use App\Http\Controllers\Api\V1\ExternalMediaAccountApiController;
use App\Http\MiddlewareIsolationGuard;
use App\Http\Pipeline;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\AniListPlugin\Services\AniListApiClient;
use App\Plugins\KitsuPlugin\Services\KitsuApiClient;
use App\Plugins\MyAnimeListPlugin\Services\MalApiClient;
use App\Services\ExternalMediaListAccountService;
use App\Services\ProfileTabService;
use App\View\Components\AbstractComponent;
use App\View\Components\ComponentRegistry;
use App\View\ShortcodeEngine;
use App\View\SlotRegistry;
use App\View\TemplateEngine;
use App\View\ThemeManager;
use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Container\Container as FrameworkContainer;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\ExtensionSourceInterface;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Engine\BootCoordinator;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use RuntimeException;

final class ExternalMediaListsAndIsolationTest extends TestCase
{
    private string $tempStorageDir;

    protected function setUp(): void
    {
        parent::setUp();
        CoreIsolationBoundary::reset();
        Hook::clear();
        SlotRegistry::clear();
        ShortcodeEngine::clear();
        $this->tempStorageDir = sys_get_temp_dir() . '/manux_ext_lists_' . bin2hex(random_bytes(4));
        @mkdir($this->tempStorageDir, 0775, true);
    }

    protected function tearDown(): void
    {
        CoreIsolationBoundary::reset();
        if (is_dir($this->tempStorageDir)) {
            foreach (glob($this->tempStorageDir . '/*') ?: [] as $file) {
                @unlink($file);
            }
            @rmdir($this->tempStorageDir);
        }
        parent::tearDown();
    }

    public function testLinkSyncAndShowcaseAniListKitsuAndMyAnimeListOnProfile(): void
    {
        $mockHttp = new class () implements HttpClientInterface {
            public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
            {
                if (str_contains($url, 'graphql.anilist.co')) {
                    $type = (json_decode($body, true)['variables']['type'] ?? 'ANIME');
                    $entry = $type === 'MANGA'
                        ? ['id' => 11, 'status' => 'CURRENT', 'score' => 9.0, 'progress' => 45, 'media' => ['id' => 30013, 'siteUrl' => 'https://anilist.co/manga/30013', 'title' => ['english' => 'One Piece'], 'chapters' => 1100, 'coverImage' => ['large' => 'https://img.example/op.jpg']]]
                        : ['id' => 10, 'status' => 'COMPLETED', 'score' => 9.5, 'progress' => 24, 'media' => ['id' => 1535, 'siteUrl' => 'https://anilist.co/anime/1535', 'title' => ['english' => 'Steins;Gate'], 'episodes' => 24, 'coverImage' => ['large' => 'https://img.example/sg.jpg']]];
                    return new HttpResponse(200, json_encode(['data' => ['MediaListCollection' => ['lists' => [['entries' => [$entry]]]]]]), []);
                }
                if (str_contains($url, 'kitsu.io/api/edge/users')) {
                    return new HttpResponse(200, json_encode(['data' => [['id' => '77', 'attributes' => ['name' => 'KitsuOtaku', 'slug' => 'kitsu-otaku']]]]), []);
                }
                if (str_contains($url, 'kitsu.io/api/edge/library-entries')) {
                    return new HttpResponse(200, json_encode([
                        'data' => [
                            ['id' => '1', 'attributes' => ['status' => 'current', 'progress' => 12, 'ratingTwenty' => 18], 'relationships' => ['anime' => ['data' => ['id' => '500', 'type' => 'anime']]]],
                            ['id' => '2', 'attributes' => ['status' => 'completed', 'progress' => 100, 'ratingTwenty' => 20], 'relationships' => ['manga' => ['data' => ['id' => '600', 'type' => 'manga']]]],
                        ],
                        'included' => [
                            ['id' => '500', 'type' => 'anime', 'attributes' => ['canonicalTitle' => 'Frieren', 'slug' => 'frieren', 'episodeCount' => 28, 'posterImage' => ['medium' => 'https://img.example/frieren.jpg']]],
                            ['id' => '600', 'type' => 'manga', 'attributes' => ['canonicalTitle' => 'Berserk', 'slug' => 'berserk', 'chapterCount' => 370, 'posterImage' => ['medium' => 'https://img.example/berserk.jpg']]],
                        ],
                    ]), []);
                }
                if (str_contains($url, 'api.jikan.moe/v4/users/')) {
                    return new HttpResponse(200, json_encode([
                        'data' => [
                            'statistics' => ['anime' => ['total_entries' => 42, 'mean_score' => 8.6, 'days_watched' => 19.4], 'manga' => ['total_entries' => 15]],
                            'favorites' => [
                                'anime' => [['mal_id' => 5114, 'title' => 'Fullmetal Alchemist: Brotherhood', 'images' => ['jpg' => ['image_url' => 'https://img.example/fmab.jpg']]]],
                                'manga' => [['mal_id' => 2, 'title' => 'Vagabond', 'images' => ['jpg' => ['image_url' => 'https://img.example/vagabond.jpg']]]],
                            ],
                        ],
                    ]), []);
                }
                return new HttpResponse(404, '{}', []);
            }
        };

        $service = new ExternalMediaListAccountService(
            settings: null,
            malProfiles: null,
            aniListClient: new AniListApiClient($mockHttp),
            kitsuClient: new KitsuApiClient($mockHttp),
            malClient: new MalApiClient(null, $mockHttp),
            storageDir: $this->tempStorageDir
        );

        $alRes = $service->linkAccount(101, ExternalListPlatform::AniList, 'AniUser99');
        self::assertTrue($alRes['success']);
        self::assertSame('Steins;Gate', $alRes['account']['anime_list'][0]['title']);
        self::assertSame('One Piece', $alRes['account']['manga_list'][0]['title']);

        $kitsuRes = $service->linkAccount(101, 'kitsu', 'KitsuOtaku');
        self::assertTrue($kitsuRes['success']);
        self::assertSame('Frieren', $kitsuRes['account']['anime_list'][0]['title']);
        self::assertSame('Berserk', $kitsuRes['account']['manga_list'][0]['title']);

        $malRes = $service->linkAccount(101, 'mal', 'MalLegend');
        self::assertTrue($malRes['success']);
        self::assertSame(42, $malRes['account']['anime_count']);
        self::assertSame('Fullmetal Alchemist: Brotherhood', $malRes['account']['anime_list'][0]['title']);

        $controller = new ExternalMediaAccountApiController($service);
        $apiResponse = $controller->userLists(new Psr7Request('GET', '/api/v1/user/101/external-lists'), '101');
        self::assertSame(200, $apiResponse->getStatusCode());
        $payload = json_decode((string)$apiResponse->getBody(), true);
        self::assertSame(['anilist', 'kitsu', 'myanimelist'], $payload['data']['platforms']);

        self::assertSame('lists', ProfileTabService::normalizeTab('lists'));
        $engine = new TemplateEngine();
        $html = ProfileTabService::renderTabPane($engine, 'lists', [
            'user' => (object)['id' => 101, 'username' => 'otaku'],
            'currentUserId' => 202,
            'isSelf' => false,
            'externalMediaAccounts' => $service->getUserExternalAccounts(101),
        ]);
        self::assertStringContainsString('AniList', $html);
        self::assertStringContainsString('Kitsu', $html);
        self::assertStringContainsString('MyAnimeList', $html);
        self::assertStringContainsString('Steins;Gate', $html);
        self::assertStringContainsString('Frieren', $html);
        self::assertStringContainsString('Fullmetal Alchemist: Brotherhood', $html);

        $service->unlinkAccount(101, ExternalListPlatform::Kitsu);
        self::assertArrayNotHasKey('kitsu', $service->getUserExternalAccounts(101));
    }

    public function testCoreBootCoordinatorIsolatesAndQuarantinesBrokenPlugin(): void
    {
        $brokenProvider = new class () implements ExtensionProviderInterface {
            public function register(ContainerInterface $container): void
            {
                throw new RuntimeException('Broken plugin registration');
            }
            public function boot(ContainerInterface $container): void
            {
            }
        };
        $healthyProvider = new class () implements ExtensionProviderInterface {
            public function register(ContainerInterface $container): void
            {
            }
            public function boot(ContainerInterface $container): void
            {
            }
        };

        $manifestBroken = new ExtensionManifest('broken_plugin', ExtensionType::PLUGIN, '1.0.0', '4.0', $brokenProvider::class);
        $manifestHealthy = new ExtensionManifest('healthy_plugin', ExtensionType::PLUGIN, '1.0.0', '4.0', $healthyProvider::class);

        $source = new class ([$manifestBroken, $manifestHealthy]) implements ExtensionSourceInterface {
            public function __construct(private array $manifests)
            {
            }
            public function discover(): iterable
            {
                return $this->manifests;
            }
            public function getFingerprint(): string
            {
                return 'fp';
            }
        };

        $stateStore = new FileExtensionStateStore(null, ['broken_plugin', 'healthy_plugin']);
        $coordinator = new BootCoordinator($stateStore);
        $coordinator->addSource($source);
        $coordinator->setFaultObserver(static function (string $extId, string $phase, \Throwable $e): void {
            CoreIsolationBoundary::recordFault(IsolationLayer::Core, $extId, 'boot.' . $phase, $e, false);
            CoreIsolationBoundary::quarantine($extId, $e->getMessage(), IsolationLayer::Core);
        });

        $snapshot = $coordinator->boot(new FrameworkContainer());
        self::assertContains('healthy_plugin', $snapshot->getActiveIds());
        self::assertNotContains('broken_plugin', $snapshot->getActiveIds());
        self::assertTrue(CoreIsolationBoundary::isQuarantined('broken_plugin'));
    }

    public function testPluginSandboxIsolatesHooksSlotsComponentsShortcodesAndEvents(): void
    {
        CoreIsolationBoundary::setCircuitBreakerThreshold(2);

        Hook::addFilter('nav.items', static fn (array $items): mixed => 'corrupted_non_array', 10, 'buggy_plugin');
        $filtered = Hook::applyFilters('nav.items', ['home']);
        self::assertSame(['home'], $filtered);

        SlotRegistry::register('profile.sidebar', static function (): string {
            throw new RuntimeException('Slot crash');
        }, 10, [], 'buggy_plugin');
        SlotRegistry::register('profile.sidebar', static fn (): string => '<div>HealthyWidget</div>', 20, [], 'healthy_plugin');

        $slotHtml = SlotRegistry::render('profile.sidebar');
        self::assertSame('<div>HealthyWidget</div>', $slotHtml);

        $brokenComp = new class () extends AbstractComponent {
            public function getName(): string
            {
                return 'crash_box';
            }
            public function getCategory(): string
            {
                return 'test';
            }
            public function getIcon(): string
            {
                return 'fa-bug';
            }
            public function getDefaultProps(): array
            {
                return [];
            }
            public function getEditableProps(): array
            {
                return [];
            }
            public function render(array $props = [], array $slots = []): string
            {
                throw new RuntimeException('Component crash');
            }
        };
        ComponentRegistry::getInstance()->register($brokenComp, 'buggy_plugin');
        self::assertSame('', ComponentRegistry::getInstance()->render('crash_box'));
        self::assertTrue(CoreIsolationBoundary::isQuarantined('buggy_plugin'));

        ShortcodeEngine::register('explode', static function (): string {
            throw new RuntimeException('Shortcode failed');
        });
        self::assertSame('Hello ', ShortcodeEngine::parse('Hello [[explode]]'));

        $dispatcher = new EventDispatcher();
        $ranSecond = false;
        $dispatcher->listen(\stdClass::class, static function (): void {
            throw new RuntimeException('First listener failed');
        });
        $dispatcher->listen(\stdClass::class, static function () use (&$ranSecond): void {
            $ranSecond = true;
        });
        $dispatcher->dispatch(new \stdClass());
        self::assertTrue($ranSecond);
    }

    public function testThemeIsolationFallsBackToDefaultThemeOnBrokenCustomTemplate(): void
    {
        $themesDir = sys_get_temp_dir() . '/manux_themes_iso_' . bin2hex(random_bytes(4));
        @mkdir($themesDir . '/default/templates', 0775, true);
        @mkdir($themesDir . '/broken_custom/templates', 0775, true);

        file_put_contents($themesDir . '/default/extension.json', json_encode([
            'id' => 'theme_default',
            'type' => 'theme',
            'contractVersion' => '4.0',
            'theme' => ['slug' => 'default', 'apiVersion' => '5.0', 'engine' => 'twig', 'templates' => 'templates'],
        ]));
        file_put_contents($themesDir . '/broken_custom/extension.json', json_encode([
            'id' => 'theme_broken_custom',
            'type' => 'theme',
            'contractVersion' => '4.0',
            'theme' => ['slug' => 'broken_custom', 'parent' => 'default', 'apiVersion' => '5.0', 'engine' => 'twig', 'templates' => 'templates'],
        ]));

        file_put_contents($themesDir . '/default/templates/widget.twig', '<div>Safe Default: {{ label }}</div>');
        file_put_contents($themesDir . '/broken_custom/templates/widget.twig', '{% if unclosed_syntax');

        $themeManager = new ThemeManager('broken_custom', $themesDir);
        $engine = new TemplateEngine($themeManager);
        $rendered = $engine->render('widget', ['label' => 'Recovered']);

        self::assertSame('<div>Safe Default: Recovered</div>', trim($rendered));
        self::assertNotEmpty(CoreIsolationBoundary::getFaults(IsolationLayer::Theme));
    }

    public function testMiddlewareIsolationGuardsExtensionMiddlewaresWhileKeepingCoreCritical(): void
    {
        $faultyPluginMiddleware = new class () implements MiddlewareInterface {
            public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
            {
                throw new RuntimeException('Plugin middleware failure');
            }
        };

        $pipeline = new Pipeline();
        $pipeline->pipeIsolated($faultyPluginMiddleware, 'faulty_ext');
        $pipeline->setFallbackHandler(new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'pipeline-survived');
            }
        });

        $response = $pipeline->handle(new Psr7Request('GET', '/test'));
        self::assertSame(200, $response->getStatusCode());
        self::assertSame('pipeline-survived', (string)$response->getBody());
        self::assertNotEmpty($response->getHeaderLine('X-Isolated-Middleware-Fallback'));
        self::assertTrue(MiddlewareIsolationGuard::isCoreCritical('App\\Http\\Middlewares\\CsrfMiddleware'));
        self::assertFalse(MiddlewareIsolationGuard::isCoreCritical('App\\Plugins\\SomePlugin\\SomeMiddleware'));
    }
}
