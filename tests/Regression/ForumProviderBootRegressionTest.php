<?php

declare(strict_types=1);

namespace Tests\Regression;

use App\Core\Container as AppContainer;
use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Engine\BootCoordinator;
use Framework\Engine\NativeProviderFactory;
use PHPUnit\Framework\TestCase;

final class ForumProviderBootRegressionTest extends TestCase
{
    public function testForumProviderBootsSuccessfullyWithNativeAdapter(): void
    {
        $rootDir = dirname(__DIR__, 2);
        $forumDir = $rootDir . '/app/Modules/Forum';
        self::assertDirectoryExists($forumDir);

        $stateStore = new FileExtensionStateStore(null, ['identity_access', 'forum']);
        $providerFactory = new NativeProviderFactory();

        $coordinator = new BootCoordinator($stateStore, null, null, null, $providerFactory);
        $coordinator->addSource(new LocalDirectoryExtensionSource([$rootDir . '/app/Modules']));

        $container = AppContainer::getInstance();
        if (!$container->has(\App\Application\Contracts\EntityStoreInterface::class)) {
            (new \App\Providers\DatabaseServiceProvider($container))->register();
        }

        $snapshot = $coordinator->boot($container);

        self::assertNotNull($snapshot);
        self::assertContains('forum', $snapshot->getActiveExtensionIds());

        $aggregator = $coordinator->getContributionAggregator();
        $routes = $aggregator->getAllRoutes();
        self::assertNotEmpty($routes);

        $translations = $aggregator->getAllTranslations();
        self::assertNotEmpty($translations);

        $router = new \App\Http\Router($container);
        $installer = new \Framework\Engine\Installer\RouteInstaller($router);
        $forumRoutes = $aggregator->getRoutes('forum');
        self::assertNotEmpty($forumRoutes);

        foreach ($forumRoutes as $r) {
            if (is_array($r)) {
                self::assertArrayHasKey('method', $r);
                self::assertArrayHasKey('path', $r);
                self::assertArrayHasKey('handler', $r);
            } else {
                self::assertTrue(method_exists($r, 'getMethods'));
                self::assertTrue(method_exists($r, 'getCallback'));
            }
        }

        $installer->install('forum', $forumRoutes);
        $installed = $installer->getInstalledRoutes();
        self::assertArrayHasKey('forum', $installed);
        self::assertNotEmpty($installed['forum']);

        $mockCategoryRepo = $this->createMock(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class);
        $mockCategoryRepo->method('findAll')->willReturn([]);
        $container->instance(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class, $mockCategoryRepo);

        $mockTranslator = $this->createMock(\App\I18n\Translator::class);
        $container->instance(\App\I18n\Translator::class, $mockTranslator);

        $mockAuth = $this->createMock(\App\Application\Contracts\PrincipalAuthorizationInterface::class);
        $container->instance(\App\Application\Contracts\PrincipalAuthorizationInterface::class, $mockAuth);

        $request = new \App\Http\Psr7Request('GET', route('api.v1.post.categories'));
        $response = $router->handle($request);

        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertIsArray($body);

        $installer->uninstall('forum');
        self::assertArrayNotHasKey('forum', $installer->getInstalledRoutes());
        $responseAfterUninstall = $router->handle($request);
        self::assertSame(404, $responseAfterUninstall->getStatusCode());
    }
}
