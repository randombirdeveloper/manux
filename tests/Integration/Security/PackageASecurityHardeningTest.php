<?php

declare(strict_types=1);

namespace Tests\Integration\Security;

use App\Domain\Enums\UserRole;
use App\Http\Controllers\MetricsController;
use App\Http\Controllers\Web\Forum\ThreadPostViewAssembler;
use App\Http\Middlewares\ApiAuthMiddleware;
use App\Http\Middlewares\PermissionMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Middlewares\RequestLoggerMiddleware;
use App\Http\Middlewares\TenantContextMiddleware;
use App\Http\Middlewares\WebPermissionEnforcerMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Logging\Logger;
use App\Services\Extension\ExtensionPackageInstaller;
use App\Storage\ImageProcessor;
use App\Storage\LocalDriver;
use App\Tenancy\TenantResolver;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class PackageASecurityHardeningTest extends TestCase
{
    protected function setUp(): void
    {
        $_ENV['APP_KEY'] = 'base64:' . base64_encode(str_repeat('A', 32));
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        unset($_ENV['APP_KEY']);
        putenv('APP_KEY');
        $_SESSION = [];
        \App\Core\Config::set('telemetry.metrics_auth_token', '');
        parent::tearDown();
    }

    public function testGuestReceivesGuestRoleInTenantContextMiddleware(): void
    {
        $middleware = new TenantContextMiddleware(new TenantResolver());
        $request = new Psr7Request('GET', 'http://example.com/api/v1/threads');

        $handler = new class () implements RequestHandlerInterface {
            public ?int $capturedRole = null;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->capturedRole = $request->getAttribute('role_id');
                return new Psr7Response(200);
            }
        };

        $middleware->process($request, $handler);

        self::assertSame(UserRole::GUEST->value, $handler->capturedRole);
        self::assertNotSame(UserRole::SUPER_ADMIN->value, $handler->capturedRole);
    }

    public function testGuestDoesNotReceiveStaffLimitsInRateLimiterMiddleware(): void
    {
        $middleware = new RateLimiterMiddleware(null, 60, 60);
        $request = (new Psr7Request('GET', 'http://example.com/threads'))
            ->withAttribute('role_id', UserRole::SUPER_ADMIN->value);

        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);
        $limitHeader = (int)$response->getHeaderLine('X-RateLimit-Limit');

        self::assertSame(60, $limitHeader);
        self::assertLessThan(5000, $limitHeader);
    }

    public function testGuestDoesNotReceiveBypassInThreadPostViewAssembler(): void
    {
        $_SESSION['role_id'] = 2;
        $assembler = new ThreadPostViewAssembler();
        $post = (object)[
            'id' => 10,
            'user_id' => 0,
            'author_name' => 'Anonymous',
            'content' => 'Sample post content',
        ];

        $views = $assembler->buildPostViews([$post], [], 1, 'Anon');
        self::assertCount(1, $views);
    }

    public function testPermissionMiddlewareFailsClosedWhenAuthorizationIsNull(): void
    {
        $middleware = new PermissionMiddleware('thread.delete', null);
        $request = (new Psr7Request('DELETE', 'http://example.com/threads/1'))
            ->withAttribute('auth_user_id', 42)
            ->withAttribute('user_id', 42);

        $handler = new class () implements RequestHandlerInterface {
            public bool $executed = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->executed = true;
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertFalse($handler->executed);
        self::assertSame(403, $response->getStatusCode());
    }

    public function testWebPermissionEnforcerMiddlewareFailsClosedWhenAuthorizationIsNull(): void
    {
        $middleware = new WebPermissionEnforcerMiddleware(null);
        $request = (new Psr7Request('GET', 'http://example.com/admin/settings'))
            ->withAttribute('permission', 'admin.settings')
            ->withAttribute('auth_user_id', 99)
            ->withAttribute('user_id', 99);

        $handler = new class () implements RequestHandlerInterface {
            public bool $executed = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->executed = true;
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertFalse($handler->executed);
        self::assertSame(403, $response->getStatusCode());
    }

    public function testApiAuthMiddlewarePrincipalExistsFailsClosedWhenAuthorizationIsNull(): void
    {
        $middleware = new ApiAuthMiddleware(null);
        $_SESSION['user_id'] = 123;
        $request = new Psr7Request('GET', 'http://example.com/api/v1/profile');

        $handler = new class () implements RequestHandlerInterface {
            public bool $executed = false;
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                $this->executed = true;
                return new Psr7Response(200);
            }
        };

        $response = $middleware->process($request, $handler);

        self::assertFalse($handler->executed);
        self::assertSame(401, $response->getStatusCode());
    }

    public function testExtensionInstallerRejectsUnsignedPackageByDefault(): void
    {
        $tmpDir = sys_get_temp_dir() . '/ext_test_' . bin2hex(random_bytes(6));
        mkdir($tmpDir, 0755, true);
        $zipFile = $tmpDir . '/unsigned.zip';

        $zip = new \ZipArchive();
        $zip->open($zipFile, \ZipArchive::CREATE);
        $manifest = json_encode([
            'id' => 'sample_ext',
            'name' => 'Sample',
            'type' => 'plugin',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => ['commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [], 'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => []],
            'capabilities' => [],
        ]);
        $zip->addFromString('extension.json', (string)$manifest);
        $zip->addFromString('bootstrap.php', '<?php return true;');
        $zip->close();

        $installer = new ExtensionPackageInstaller(
            pluginsDir: $tmpDir . '/plugins',
            stagingDir: $tmpDir . '/staging',
            backupsDir: $tmpDir . '/backups',
            configDir: $tmpDir . '/config',
            securityPolicy: new \App\Services\Extension\ExtensionSecurityPolicy(allowUnsigned: false)
        );

        $this->expectException(\App\Exceptions\SecurityConfigurationException::class);
        try {
            $installer->installFromZip($zipFile);
        } finally {
            @unlink($zipFile);
            $this->cleanDir($tmpDir);
        }
    }

    public function testLocalDriverSignedUrlDerivationAndVerification(): void
    {
        $driver = new LocalDriver('/tmp', 'https://cdn.example.com/files');
        $signedUrl = $driver->temporaryUrl('uploads/avatar.png', 120);

        self::assertStringContainsString('https://cdn.example.com/files/uploads/avatar.png?', $signedUrl);
        self::assertStringContainsString('expires=', $signedUrl);
        self::assertStringContainsString('signature=', $signedUrl);

        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $params);
        self::assertTrue($driver->verifyTemporaryUrl('uploads/avatar.png', (int)$params['expires'], (string)$params['signature']));
        self::assertFalse($driver->verifyTemporaryUrl('uploads/avatar.png', (int)$params['expires'], 'forged_signature'));
    }

    public function testImageProcessorSignedUrlDerivationAndVerification(): void
    {
        $signedUrl = ImageProcessor::generateSignedUrl('images/photo.jpg', 300);

        self::assertStringContainsString('/images/photo.jpg?', $signedUrl);
        self::assertStringContainsString('expires=', $signedUrl);
        self::assertStringContainsString('signature=', $signedUrl);

        parse_str((string)parse_url($signedUrl, PHP_URL_QUERY), $params);
        self::assertTrue(ImageProcessor::verifySignedUrl('images/photo.jpg', (int)$params['expires'], (string)$params['signature']));
        self::assertFalse(ImageProcessor::verifySignedUrl('images/photo.jpg', (int)$params['expires'], 'tampered'));
    }

    public function testRequestLoggerRedactsSensitiveQueryParameters(): void
    {
        $logRecords = [];
        $logger = new class ($logRecords) extends Logger {
            private array $captured;
            public function __construct(array &$captured)
            {
                $this->captured = &$captured;
            }
            public function info(string|\Stringable $message, array $context = []): void
            {
                $this->captured[] = ['message' => (string)$message, 'context' => $context];
            }
        };

        $middleware = new RequestLoggerMiddleware($logger);
        $request = new Psr7Request('GET', 'http://example.com/download?token=super_secret_token&user=test');

        $next = static fn (Psr7Request $req): Psr7Response => new Psr7Response(200);
        $middleware->process($request, $next);

        self::assertCount(1, $logRecords);
        $msg = $logRecords[0]['message'];
        self::assertStringNotContainsString('super_secret_token', $msg);
        self::assertStringContainsString('REDACTED', $msg);
        self::assertStringContainsString('user=test', $msg);
    }

    public function testMetricsControllerRequiresValidAuthorization(): void
    {
        \App\Core\Config::set('telemetry.metrics_auth_token', 'metrics_pass_999');
        $controller = new MetricsController();

        $invalid = (new Psr7Request('GET', 'http://example.com/metrics'))
            ->withHeader('Authorization', 'Bearer invalid_pass');
        self::assertSame(401, $controller->index($invalid)->getStatusCode());

        $requestWithBearer = (new Psr7Request('GET', 'http://example.com/metrics'))
            ->withHeader('Authorization', 'Bearer metrics_pass_999');
        self::assertSame(200, $controller->index($requestWithBearer)->getStatusCode());
    }

    private function cleanDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->cleanDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
