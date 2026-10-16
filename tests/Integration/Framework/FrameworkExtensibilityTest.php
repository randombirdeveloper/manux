<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use Framework\Adapter\Http\StandardPipeline;
use Framework\Adapter\Http\StandardRouter;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Application;
use Framework\Constants\HttpStatus;
use Framework\Container\Container;
use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Engine\BootCoordinator;
use Framework\Http\Response;
use PHPUnit\Framework\TestCase;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class FrameworkExtensibilityTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/framework_ext_test_' . bin2hex(random_bytes(4));
        mkdir($this->tempDir . '/SampleExt', 0777, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempDir)) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator($this->tempDir, \RecursiveDirectoryIterator::SKIP_DOTS),
                \RecursiveIteratorIterator::CHILD_FIRST
            );
            foreach ($files as $file) {
                if ($file->isDir()) {
                    rmdir($file->getPathname());
                } else {
                    unlink($file->getPathname());
                }
            }
            rmdir($this->tempDir);
        }
    }

    public function testSampleExtensionIsDiscoveredAndExecutesWithoutCoreChanges(): void
    {
        $providerCode = <<<'PHP'
<?php

declare(strict_types=1);

namespace SampleExtNamespace;

use Framework\Contracts\Extension\ExtensionProviderInterface;
use Framework\Contracts\Extension\RouteContributorInterface;
use Framework\Http\Response;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class SampleProvider implements ExtensionProviderInterface, RouteContributorInterface
{
    public function register(ContainerInterface $container): void
    {
    }

    public function boot(ContainerInterface $container): void
    {
    }

    public function routes(): iterable
    {
        return [
            [
                'method' => 'GET',
                'path' => '/sample-ext-route',
                'handler' => function (ServerRequestInterface $req): ResponseInterface {
                    return new Response(200, [], 'sample extension response');
                },
            ],
        ];
    }
}
PHP;
        file_put_contents($this->tempDir . '/SampleExt/SampleProvider.php', $providerCode);
        \App\Core\FileLoader::requireOnce($this->tempDir . '/SampleExt/SampleProvider.php');

        $manifestData = [
            'id' => 'sample_ext',
            'name' => 'Sample Extension',
            'type' => 'plugin',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'provider' => 'SampleExtNamespace\\SampleProvider',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => [
                'required' => [],
                'optional' => [],
                'conflicts' => [],
            ],
            'requires' => ['framework' => '>=3.0.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => [
                'commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [],
                'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => [],
            ],
            'capabilities' => ['routes'],
        ];
        file_put_contents(
            $this->tempDir . '/SampleExt/extension.json',
            json_encode($manifestData, JSON_PRETTY_PRINT)
        );

        $container = new Container();
        $router = new StandardRouter($container);
        $pipeline = new StandardPipeline();
        $stateStore = new FileExtensionStateStore(null, ['sample_ext']);
        $source = new LocalDirectoryExtensionSource([$this->tempDir]);

        $coordinator = new BootCoordinator($stateStore);
        $coordinator->addSource($source);

        $app = new Application($container, $router, $pipeline, null, $coordinator);
        $app->boot();

        $routes = $coordinator->getContributionAggregator()->getAllRoutes();
        self::assertCount(1, $routes);
        self::assertSame('/sample-ext-route', $routes[0]['path']);

        $request = new \App\Http\Psr7Request('GET', '/sample-ext-route');
        $response = $app->handle($request);

        self::assertSame(HttpStatus::OK->value, $response->getStatusCode());
        self::assertSame('sample extension response', (string)$response->getBody());
    }
}
