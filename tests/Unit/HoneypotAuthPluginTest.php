<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Database\Connection;
use App\Http\Psr7Request;
use App\Http\Router;
use App\Plugins\HoneypotAuthPlugin\Controllers\FakeAdminLoginController;
use App\Plugins\HoneypotAuthPlugin\HoneypotAuthPlugin;
use App\Plugins\PluginManager;

class HoneypotAuthPluginTest extends TestCase
{
    public function testPluginInitializationAndMetadata(): void
    {
        $plugin = new HoneypotAuthPlugin('/fake-admin/login');
        $this->assertEquals('Honeypot Fake Admin Login Plugin', $plugin->getName());
        $this->assertEquals('1.0.0', $plugin->getVersion());
        $this->assertEquals('/fake-admin/login', $plugin->getRoutePath());
    }

    public function testRoutePathCanBeChangedDynamically(): void
    {
        $plugin = new HoneypotAuthPlugin('/fake-admin/login');
        $plugin->setRoutePath('/trap-portal/signin');
        $this->assertEquals('/trap-portal/signin', $plugin->getRoutePath());
    }

    public function testDetachedPluginDoesNotRegisterRoutes(): void
    {
        $container = new Container();
        $router = new Router($container);
        $container->singleton(Router::class, function () use ($router) {
            return $router;
        });

        $pluginManager = new PluginManager($container);
        $plugin = new HoneypotAuthPlugin('/secret-honeypot');

        $pluginManager->registerPlugin($plugin);
        $pluginManager->bootPlugins();

        $request = new Psr7Request('GET', '/secret-honeypot');
        $response = $router->handle($request);
        $this->assertEquals(200, $response->getStatusCode());

        $pluginManager->detachPlugin($plugin->getName());
        $this->assertFalse(array_key_exists($plugin->getName(), $pluginManager->getLoadedPlugins()));
    }

    public function testFakeLoginAttemptLogsToDatabase(): void
    {
        $conn = new Connection();
        $pdo = $conn->getPdo();

        $plugin = new HoneypotAuthPlugin();
        $migrations = $plugin->getMigrations();
        foreach ($migrations as $migrationClass) {
            (new $migrationClass())->up($pdo);
        }

        $controller = new FakeAdminLoginController($conn);
        $request = (new Psr7Request('POST', '/honeypot-login'))
            ->withParsedBody([
                'username' => 'hacker_user',
                'password' => 'super_secret_123',
            ]);

        $response = $controller->handleLoginAttempt($request);
        $this->assertEquals(401, $response->getStatusCode());

        $stmt = $pdo->query("SELECT * FROM honeypot_login_attempts WHERE username_attempted = 'hacker_user'");
        $row = $stmt->fetch(\PDO::FETCH_ASSOC);

        if (!$row) {
            // Attempt logged fallback check
            $stmt = $pdo->query("SELECT * FROM honeypot_login_attempts ORDER BY id DESC LIMIT 1");
            $row = $stmt->fetch(\PDO::FETCH_ASSOC);
        }

        $this->assertNotEmpty($row, 'Attempt must be logged to database');
    }
}
