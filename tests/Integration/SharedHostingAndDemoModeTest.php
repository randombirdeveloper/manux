<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\ArrayCache;
use App\Core\Bootstrap\NativeAutoloader;
use App\Core\Container;
use App\Core\Path;
use App\Enums\MailDriver;
use App\Http\Controllers\Admin\AdminSettingsController;
use App\Http\Controllers\System\SystemCronController;
use App\Http\Middlewares\DemoModeMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Router;
use App\Installer\Services\DatabaseTester;
use App\Installer\Services\EnvironmentWriter;
use App\Notifications\Drivers\NativeMailer;
use App\Notifications\MailerInterface;
use App\Providers\MailServiceProvider;
use App\Queue\Job;
use App\Queue\PhpJobSerializer;
use App\Queue\drivers\FileQueueDriver;
use App\Realtime\PresenceTracker;
use App\Services\System\HostingTaskRunner;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

final class SharedHostingTestQueueJob extends Job
{
    public static int $handledCount = 0;

    public function handle(): void
    {
        self::$handledCount++;
    }
}

class SharedHostingAndDemoModeTest extends TestCase
{
    public function testApacheHtaccessAndZeroComposerEntrypointsExist(): void
    {
        $rootHtaccess = Path::base('.htaccess');
        $publicHtaccess = Path::public('.htaccess');
        $rootIndex = Path::base('index.php');
        $bootstrapAutoload = Path::base('bootstrap/autoload.php');

        $this->assertTrue(file_exists($rootHtaccess));
        $this->assertTrue(file_exists($publicHtaccess));
        $this->assertTrue(file_exists($rootIndex));
        $this->assertTrue(file_exists($bootstrapAutoload));

        $rootContent = (string)file_get_contents($rootHtaccess);
        $this->assertTrue(str_contains($rootContent, 'RewriteRule'));
    }

    public function testNativeAutoloaderResolvesCoreAndVendorClassesWithoutComposer(): void
    {
        NativeAutoloader::register(Path::base());

        $this->assertTrue(NativeAutoloader::isRegistered());
        $resolvedApp = NativeAutoloader::resolveClassFile(HostingTaskRunner::class);
        $resolvedFramework = NativeAutoloader::resolveClassFile(\Framework\Engine\ExtensionAutoloader::class);
        $resolvedTwig = NativeAutoloader::resolveClassFile(\Twig\Environment::class);

        $this->assertNotNull($resolvedApp);
        $this->assertFileExists($resolvedApp);
        $this->assertNotNull($resolvedFramework);
        $this->assertFileExists($resolvedFramework);
        $this->assertNotNull($resolvedTwig);
        $this->assertFileExists($resolvedTwig);
    }

    public function testHostingTaskRunnerProcessesQueueAndWritesHeartbeat(): void
    {
        SharedHostingTestQueueJob::$handledCount = 0;
        $tempDir = sys_get_temp_dir() . '/hosting_runner_' . bin2hex(random_bytes(6));
        @mkdir($tempDir, 0775, true);

        try {
            $serializer = new PhpJobSerializer([SharedHostingTestQueueJob::class]);
            $queue = new FileQueueDriver($tempDir . '/queue', $serializer);
            $queue->push(new SharedHostingTestQueueJob(), 'default');

            $lockFile = $tempDir . '/hosting.lock';
            $heartbeatFile = $tempDir . '/heartbeat.json';

            $this->assertTrue(HostingTaskRunner::shouldRunOpportunistic(60, $heartbeatFile));

            $runner = new HostingTaskRunner($queue, null, null, null, $lockFile, $heartbeatFile);
            $result = $runner->run(10, 10, 10, false, ['default']);

            $this->assertSame('completed', $result['status']);
            $this->assertSame(1, $result['processed_jobs']);
            $this->assertSame(1, SharedHostingTestQueueJob::$handledCount);
            $this->assertFileExists($heartbeatFile);
            $this->assertFalse(HostingTaskRunner::shouldRunOpportunistic(60, $heartbeatFile));
        } finally {
            $this->cleanupTempDir($tempDir);
        }
    }

    public function testSystemCronControllerEnforcesTokenAndRunsTasks(): void
    {
        $tempDir = sys_get_temp_dir() . '/sys_cron_' . bin2hex(random_bytes(6));
        @mkdir($tempDir, 0775, true);

        $previousCronToken = $_ENV['CRON_SECRET_TOKEN'] ?? null;
        $_ENV['CRON_SECRET_TOKEN'] = 'shared-hosting-secret-123';
        putenv('CRON_SECRET_TOKEN=shared-hosting-secret-123');

        try {
            $queue = new FileQueueDriver($tempDir . '/queue');
            $runner = new HostingTaskRunner($queue, null, null, null, $tempDir . '/cron.lock', $tempDir . '/hb.json');
            $controller = new SystemCronController($runner);

            $unauthReq = new Psr7Request('GET', '/system/cron?token=wrong-token');
            $unauthRes = $controller->run($unauthReq);
            $this->assertSame(401, $unauthRes->getStatusCode());

            $authReq = new Psr7Request('GET', '/system/cron?token=shared-hosting-secret-123&max_jobs=5&max_seconds=5');
            $authRes = $controller->run($authReq);
            $this->assertSame(200, $authRes->getStatusCode());

            $payload = json_decode((string)$authRes->getBody(), true);
            $this->assertSame('ok', $payload['status'] ?? null);
            $this->assertSame('completed', $payload['data']['status'] ?? null);
        } finally {
            if ($previousCronToken === null) {
                unset($_ENV['CRON_SECRET_TOKEN']);
                putenv('CRON_SECRET_TOKEN');
            } else {
                $_ENV['CRON_SECRET_TOKEN'] = $previousCronToken;
                putenv('CRON_SECRET_TOKEN=' . $previousCronToken);
            }
            $this->cleanupTempDir($tempDir);
        }
    }

    public function testMailDriverEnumAndNativeMailerResolution(): void
    {
        $this->assertSame(MailDriver::Native, MailDriver::fromConfig('native'));
        $this->assertSame(MailDriver::Native, MailDriver::fromConfig('mail'));
        $this->assertSame(MailDriver::Sendmail, MailDriver::fromConfig('sendmail'));

        $prevDriver = $_ENV['MAIL_DRIVER'] ?? null;
        $_ENV['MAIL_DRIVER'] = 'native';
        \App\Core\Config::set('mail.driver', 'native');

        try {
            $container = new Container();
            $provider = new MailServiceProvider($container);
            $provider->register($container);

            $mailer = $container->get(MailerInterface::class);
            $this->assertInstanceOf(NativeMailer::class, $mailer);
        } finally {
            if ($prevDriver === null) {
                unset($_ENV['MAIL_DRIVER']);
            } else {
                $_ENV['MAIL_DRIVER'] = $prevDriver;
            }
        }
    }

    public function testPresenceTrackerPersistsWithCacheFallbackWithoutRedis(): void
    {
        PresenceTracker::reset();
        $cache = new ArrayCache();
        PresenceTracker::setCache($cache);

        try {
            PresenceTracker::join('thread.42', 7, ['username' => 'syrox'], 60);
            $members = PresenceTracker::getMembers('thread.42');
            $this->assertCount(1, $members);
            $this->assertSame('syrox', $members[0]['username'] ?? null);

            PresenceTracker::leave('thread.42', 7);
            $this->assertCount(0, PresenceTracker::getMembers('thread.42'));
        } finally {
            PresenceTracker::reset();
        }
    }

    public function testInstallerZeroConfigSqliteAndEnvironmentGeneration(): void
    {
        $tempDir = sys_get_temp_dir() . '/installer_sqlite_' . bin2hex(random_bytes(6));
        @mkdir($tempDir, 0775, true);

        try {
            $tester = new DatabaseTester();
            $dbPath = $tempDir . '/forum.sqlite';
            $res = $tester->testConnection([
                'driver' => 'sqlite',
                'database' => $dbPath,
            ]);
            $this->assertTrue($res['success']);
            $this->assertFileExists($dbPath);

            $writer = new EnvironmentWriter();
            $envFile = $tempDir . '/.env';
            $written = $writer->generate([
                'app_name' => 'Test Hosting Forum',
                'app_url' => 'https://forum.example.com',
                'locale' => 'tr',
                'db_connection' => 'sqlite',
                'db_name' => '',
            ], $envFile);

            $this->assertTrue($written);
            $envContent = (string)file_get_contents($envFile);
            $this->assertStringContainsString('DB_CONNECTION=sqlite', $envContent);
            $this->assertStringContainsString('DB_DATABASE=storage/database.sqlite', $envContent);
            $this->assertStringContainsString('MAIL_DRIVER=native', $envContent);
            $this->assertStringContainsString('CRON_SECRET_TOKEN=', $envContent);
        } finally {
            $this->cleanupTempDir($tempDir);
        }
    }

    public function testDemoModeMiddlewareBlocksMutations(): void
    {
        $settingsMgr = new SettingsSchemaManager();
        $settingsMgr->updateSetting('demo_mode', true);

        $middleware = new DemoModeMiddleware($settingsMgr);

        $getReq = new Psr7Request('GET', route_path('admin.categories.store'));
        $postReq = new Psr7Request('POST', route_path('admin.categories.store'), [], 'json', '1.1', [], [], ['Accept' => 'application/json']);

        $dummyHandler = new class () implements \Psr\Http\Server\RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): \Psr\Http\Message\ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $getRes = $middleware->process($getReq, $dummyHandler);
        $this->assertSame(200, $getRes->getStatusCode());

        $postRes = $middleware->process($postReq, $dummyHandler);
        $this->assertSame(403, $postRes->getStatusCode());

        $settingsMgr->updateSetting('demo_mode', false);
    }

    public function testCustom404PageRendering(): void
    {
        $settingsMgr = new SettingsSchemaManager();
        $settingsMgr->updateSetting('custom_404_title', 'Özel Sayfa Bulunamadı');
        $settingsMgr->updateSetting('custom_404_content', 'Aradığınız içerik kaldırılmıştır.');

        $router = new Router();
        \App\Core\FileLoader::load('routes.web', ['router' => $router]);

        $req = new Psr7Request('GET', '/non-existent-route-999');
        $res = $router->handle($req);

        $this->assertSame(404, $res->getStatusCode());
        $body = (string)$res->getBody();
        $this->assertTrue(str_contains($body, 'Özel Sayfa Bulunamadı'));
    }

    public function testSuperAdminGuardOnSettingsStore(): void
    {
        $controller = app(AdminSettingsController::class);

        $req = new Psr7Request('POST', route_path('admin.settings.store'), [], 'php://input', '1.1', [], [], [], ['site_name' => 'Hacked Name']);
        $req = $req->withAttribute('user_id', 999);

        $res = $controller->store($req);
        $this->assertSame(403, $res->getStatusCode());
    }

    private function cleanupTempDir(string $dir): void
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
                $this->cleanupTempDir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
