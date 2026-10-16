<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins\BlogPlugin;

use App\Adapters\AppRouteInstaller;
use App\Core\Container;
use App\Database\Connection;
use App\Http\Psr7Request;
use App\Plugins\BlogPlugin\BlogPluginServiceProvider;
use App\Plugins\BlogPlugin\BlogRegistrar;
use App\Plugins\BlogPlugin\Migrations\CreateBlogTablesMigration;
use Framework\Engine\ExtensionRegistrationContext;
use Framework\Engine\ExtensionRuntimeContext;
use PHPUnit\Framework\TestCase;

final class BlogAuthorRoutesIntegrationTest extends TestCase
{
    private mixed $app;

    protected function setUp(): void
    {
        BlogRegistrar::detachServices();

        $this->app = \App\Core\FileLoader::load('bootstrap.app');
        $container = $this->app->getContainer();

        $pluginDir = dirname(__DIR__, 4) . '/app/Plugins/BlogPlugin';
        $provider = new BlogPluginServiceProvider();

        $regContext = new ExtensionRegistrationContext($container, 'blog', $pluginDir);
        $provider->register($regContext);

        $runtimeContext = new ExtensionRuntimeContext($container, 'blog', $pluginDir, 'testing', true);
        $provider->boot($runtimeContext);

        (new \App\Application\Admin\Plugins\PluginAdminService())->enablePlugin('blog');

        $installer = new AppRouteInstaller($this->app->getRouter());
        $installer->install('blog', $provider->routes());

        foreach ($provider->views() as $viewSource) {
            \App\Core\View\ViewRegistry::getDefaultInstance()->registerSource($viewSource);
        }

        $conn = $container->get(Connection::class);
        $pdo = $conn->getPdo();

        $migration = new CreateBlogTablesMigration();
        $migration->up($pdo);

        $pdo->exec('DELETE FROM users WHERE id = 9001');
        $now = date('Y-m-d H:i:s');
        $checkStmt = $pdo->query('SELECT id, role_id FROM users WHERE id = 1');
        $u1 = $checkStmt ? $checkStmt->fetch(\PDO::FETCH_ASSOC) : null;
        if (!$u1) {
            $stmt1 = $pdo->prepare('INSERT INTO users (id, username, email, password_hash, status, is_active, role_id, created_at, updated_at) VALUES (1, ?, ?, ?, 1, 1, 1, ?, ?)');
            $stmt1->execute(['admin', 'admin@forum.local', 'dummyhash', $now, $now]);
        } elseif ((int)$u1['role_id'] !== 1) {
            $pdo->exec('UPDATE users SET role_id = 1 WHERE id = 1');
        }

        $stmt = $pdo->prepare('INSERT INTO users (id, username, email, password_hash, status, is_active, role_id, created_at, updated_at) VALUES (9001, ?, ?, ?, 1, 1, 2, ?, ?)');
        $stmt->execute(['author1', 'author1@example.com', 'dummyhash', $now, $now]);

        unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['admin_user_id']);
    }

    protected function tearDown(): void
    {
        if (isset($this->app)) {
            try {
                $conn = $this->app->getContainer()->get(Connection::class);
                $conn->getPdo()->exec('DELETE FROM users WHERE id = 9001');
            } catch (\Throwable) {
            }
        }
        unset($_SESSION['user'], $_SESSION['user_id'], $_SESSION['admin_user_id']);
        BlogRegistrar::detachServices();
        if (class_exists(\App\Core\View\ViewRegistry::class)) {
            \App\Core\View\ViewRegistry::getDefaultInstance()->unregisterPlugin('blog');
        }
        if (class_exists(\App\View\Theme\ThemeHookEngine::class)) {
            \App\View\Theme\ThemeHookEngine::getInstance()->clear();
        }
    }

    public function testGuestIsRedirectedFromAuthorCreateRoute(): void
    {
        $request = new Psr7Request('GET', '/blog/yeni');
        $response = $this->app->handle($request);

        self::assertSame(302, $response->getStatusCode());
        self::assertStringContainsString('return_to=%2Fblog%2Fyeni', $response->getHeaderLine('Location'));
    }

    public function testGuestIsRedirectedFromMyPostsRoute(): void
    {
        $request = new Psr7Request('GET', '/blog/yazilarim');
        $response = $this->app->handle($request);

        self::assertSame(302, $response->getStatusCode());
        self::assertStringContainsString('return_to=%2Fblog%2Fyazilarim', $response->getHeaderLine('Location'));
    }

    public function testAuthenticatedAuthorCanAccessCreateRoute(): void
    {
        $_SESSION['user_id'] = 9001;

        $request = new Psr7Request('GET', '/blog/yeni');
        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode(), (string)$response->getBody());
        $body = (string)$response->getBody();
        self::assertStringContainsString('id="blog-editor-form"', $body);
        self::assertStringContainsString("data-rich-editor='true'", $body);
        self::assertStringContainsString('data-blog-editor-status', $body);
        self::assertStringContainsString('name="_token"', $body);
    }

    public function testAuthenticatedAuthorCanAutosaveWithCanonicalSessionId(): void
    {
        $_SESSION['user_id'] = 9001;

        $request = new Psr7Request(
            'POST',
            '/api/v1/blog/autosave',
            ['Accept' => 'application/json'],
            http_build_query([
                'title' => 'Otomatik kayıt testi',
                'content' => 'Gelişmiş editör içeriği',
                'excerpt' => '',
                'tags' => '',
                '_token' => \App\Http\Middlewares\CsrfMiddleware::getToken(),
            ])
        );
        $response = $this->app->handle($request);
        $payload = json_decode((string)$response->getBody(), true);

        self::assertSame(200, $response->getStatusCode(), (string)$response->getBody());
        self::assertTrue((bool)($payload['success'] ?? false));
        self::assertGreaterThan(0, (int)($payload['post_id'] ?? 0));
        self::assertSame(1, (int)($payload['version'] ?? 0));
    }

    public function testAuthenticatedAuthorCanAccessMyPostsRoute(): void
    {
        $_SESSION['user_id'] = 9001;

        $request = new Psr7Request('GET', '/blog/yazilarim');
        $response = $this->app->handle($request);

        self::assertSame(200, $response->getStatusCode());
        self::assertStringContainsString('blog-dashboard-header', (string)$response->getBody());
    }
}
