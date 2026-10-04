<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Console\Kernel as ConsoleKernel;
use App\Core\App;
use App\Core\Bootstrap\ApplicationBootstrap;
use App\Core\Container;
use App\Core\Path;
use App\Http\Router;
use PHPUnit\Framework\TestCase;

final class ApplicationBootstrapTest extends TestCase
{
    protected function tearDown(): void
    {
        ApplicationBootstrap::reset();
        parent::tearDown();
    }

    public function testCreateHttpAppReturnsConfiguredAppInstance(): void
    {
        $app = ApplicationBootstrap::createHttpApp(Path::base());

        self::assertInstanceOf(App::class, $app);

        $container = Container::getInstance();
        self::assertTrue($container->has(Router::class));
    }

    public function testCreateConsoleKernelReturnsConfiguredKernelInstance(): void
    {
        $kernel = ApplicationBootstrap::createConsoleKernel(Path::base());

        self::assertInstanceOf(ConsoleKernel::class, $kernel);
    }
}
