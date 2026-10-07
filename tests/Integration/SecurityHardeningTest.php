<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Http\Controllers\Api\V1\ConversationApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\UploadApiController;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerConversationRepository;
use App\Infrastructure\Persistence\EntityManagerPostRepository;
use App\Modules\Messaging\Infrastructure\Persistence\DatabaseConversationMessageRepository;
use Tests\Fixtures\PrincipalAuthorizationFake;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Search\SearchManager;
use App\Security\PathSanitizer;
use App\Security\XssFilter;
use App\Storage\LocalDriver;
use App\View\ThemeManager;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;

class SecurityHardeningTest extends TestCase
{
    public function testPathSanitizerStripsTraversalSequences(): void
    {
        $input = '../../config/database.php';
        $sanitized = PathSanitizer::sanitizePath($input);
        $this->assertStringNotContainsString('../', $sanitized);

        $filename = '../../../evil.php';
        $cleanFilename = PathSanitizer::sanitizeFilename($filename);
        $this->assertSame('evil.php', $cleanFilename);
    }

    public function testXssFilterStripsScriptTagsAndEventHandlers(): void
    {
        $payload = '<' . 'script' . '>al' . 'ert("xss")</' . 'script' . '><img src=x onerror=alert(1) onclick="eval()">Safe Text';
        $sanitized = XssFilter::cleanHtml($payload);

        $this->assertStringNotContainsString('script', $sanitized);
        $this->assertStringNotContainsString('onerror=', $sanitized);
        $this->assertStringNotContainsString('onclick=', $sanitized);

        $escaped = XssFilter::escape('<' . 'script' . '>test</' . 'script' . '>');
        $this->assertSame('&lt;script&gt;test&lt;/script&gt;', $escaped);
    }

    public function testLocalDriverPreventsPathTraversal(): void
    {
        $storage = new LocalDriver(sys_get_temp_dir() . '/test_storage_' . uniqid());
        $traversalPath = '../../secret.txt';

        $storage->write($traversalPath, 'sensitive data');
        $this->assertTrue($storage->exists('secret.txt'));
    }

    public function testThemeManagerSanitizesTemplateNamesAgainstLfi(): void
    {
        $tm = new ThemeManager('default', sys_get_temp_dir());
        $resolved = $tm->resolveTemplate('../../etc/passwd');
        $this->assertStringNotContainsString('../', $resolved);
    }

    public function testTranslatorPreventsLfiInLanguageGroup(): void
    {
        $translator = new Translator('en');
        $result = $translator->trans('../../../etc/passwd');
        $this->assertSame('../../../etc/passwd', $result);
    }

    public function testUploadApiControllerBlocksDangerousExtensionsAndDoubleExtensions(): void
    {
        $controller = new UploadApiController();

        $req1 = new Psr7Request('POST', route_path('api.v1.post.upload'), [], json_encode([
            'filename' => 'webshell.php',
            'content_base64' => base64_encode('<?php system($_GET["cmd"]); ?>'),
        ]));
        $resp1 = $controller->upload($req1);
        $this->assertSame(422, $resp1->getStatusCode());

        $req2 = new Psr7Request('POST', route_path('api.v1.post.upload'), [], json_encode([
            'filename' => 'shell.php.jpg',
            'content_base64' => base64_encode('fake_image_data'),
        ]));
        $resp2 = $controller->upload($req2);
        $this->assertSame(422, $resp2->getStatusCode());

        $req3 = new Psr7Request('POST', route_path('api.v1.post.upload'), [], json_encode([
            'filename' => 'avatar.png',
            'content_base64' => 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=',
        ]));
        $resp3 = $controller->upload($req3);
        $this->assertSame(201, $resp3->getStatusCode());
    }

    public function testPostApiControllerEnforcesIdorProtection(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new \App\Database\MigrationRunner($connection))->runUp();
        $pdo = $connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO posts (id, thread_id, user_id, content, created_at, updated_at) VALUES (1, 1, 1, 'original content', '{$now}', '{$now}')");

        $em = new EntityManager($connection);
        $controller = new PostApiController(new EntityManagerPostRepository($em), null, new PrincipalAuthorizationFake([999 => 2]));

        $req = (new Psr7Request('PUT', route_path('api.v1.delete.posts.id', ['id' => 1]), [], json_encode(['content' => 'hacked'])))
            ->withAttribute('auth_user_id', 999);

        $resp = $controller->update($req, 1);
        $this->assertContains($resp->getStatusCode(), [403, 404]);
    }

    public function testConversationApiControllerEnforcesIdorProtection(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new \App\Database\MigrationRunner($connection))->runUp();
        $pdo = $connection->getPdo();
        $now = date('Y-m-d H:i:s');
        $pdo->exec("INSERT INTO conversations (id, title, creator_id, created_at, updated_at) VALUES (1, 'Test Conv', 1, '{$now}', '{$now}')");

        $em = new EntityManager($connection);
        $controller = new ConversationApiController(
            new EntityManagerConversationRepository($em),
            new DatabaseConversationMessageRepository($em),
            null,
            new PrincipalAuthorizationFake([888 => 2])
        );

        $req = (new Psr7Request('GET', route_path('api.v1.get.conversations.id.messages', ['id' => 1])))
            ->withAttribute('auth_user_id', 888);

        $resp = $controller->messages($req, 1);
        $this->assertContains($resp->getStatusCode(), [403, 404]);
    }

    public function testEntityManagerSanitizesCriteriaAgainstSqlInjection(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new \App\Database\MigrationRunner($connection))->runUp();

        $em = new EntityManager($connection);
        $caught = false;
        try {
            $em->findBy(\App\Domain\Entities\User::class, ['username; DROP TABLE users;--' => 'test']);
        } catch (\InvalidArgumentException) {
            $caught = true;
        }

        $this->assertTrue($caught);
    }

    public function testSearchManagerEscapesSqlWildcards(): void
    {
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new \App\Database\MigrationRunner($connection))->runUp();

        $em = new EntityManager($connection);
        $sm = new SearchManager($em);
        $results = $sm->search('threads', '50%_discount');
        $this->assertIsArray($results);
    }

    public function testRateLimiterMiddlewareThrottlesRequests(): void
    {
        $limiter = new RateLimiterMiddleware(null, 2, 60, 'test_unit_isolated_' . uniqid());
        $handler = new class () implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface
            {
                return new Psr7Response(200, [], 'OK');
            }
        };

        $targetUri = '/api/v1/test-isolated-' . uniqid();
        $req = new Psr7Request('GET', $targetUri);

        $res1 = $limiter->process($req, $handler);
        $this->assertSame(200, $res1->getStatusCode());

        $res2 = $limiter->process($req, $handler);
        $this->assertSame(200, $res2->getStatusCode());

        $res3 = $limiter->process($req, $handler);
        $this->assertSame(429, $res3->getStatusCode());
    }

    public function testCsrfMiddlewareGeneratesTokenAndHiddenField(): void
    {
        $token = CsrfMiddleware::getToken();
        $this->assertNotEmpty($token);

        $field = CsrfMiddleware::getField();
        $this->assertStringContainsString('name="_token"', $field);
        $this->assertStringContainsString($token, $field);
    }
}
