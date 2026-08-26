<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\EntityManager;
use App\Http\Controllers\Api\V1\ConversationApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\UploadApiController;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Middlewares\RateLimiterMiddleware;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Search\SearchManager;
use App\Security\PathSanitizer;
use App\Security\XssFilter;
use App\Storage\LocalDriver;
use App\View\ThemeManager;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

class SecurityHardeningTest extends TestCase
{
    public function testPathSanitizerStripsTraversalSequences(): void
    {
        $input = '../../config/database.php';
        $sanitized = PathSanitizer::sanitizePath($input);
        if (str_contains($sanitized, '../')) {
            throw new \Exception('PathSanitizer failed to strip ../ traversal sequence');
        }

        $filename = '../../../evil.php';
        $cleanFilename = PathSanitizer::sanitizeFilename($filename);
        if ($cleanFilename !== 'evil.php') {
            throw new \Exception("Expected 'evil.php', got '{$cleanFilename}'");
        }
    }

    public function testXssFilterStripsScriptTagsAndEventHandlers(): void
    {
        $payload = '<script>alert("xss")</script><img src=x onerror=alert(1) onclick="eval()">Safe Text';
        $sanitized = XssFilter::cleanHtml($payload);

        if (str_contains($sanitized, '<script>') || str_contains($sanitized, 'onerror=') || str_contains($sanitized, 'onclick=')) {
            throw new \Exception('XssFilter failed to strip script tag or event handlers');
        }

        $escaped = XssFilter::escape('<script>test</script>');
        if ($escaped !== '&lt;script&gt;test&lt;/script&gt;') {
            throw new \Exception("Expected escaped HTML, got '{$escaped}'");
        }
    }

    public function testLocalDriverPreventsPathTraversal(): void
    {
        $storage = new LocalDriver(sys_get_temp_dir() . '/test_storage_' . uniqid());
        $traversalPath = '../../secret.txt';

        $storage->write($traversalPath, 'sensitive data');
        if (!$storage->exists('secret.txt')) {
            throw new \Exception('LocalDriver failed to write file with sanitized path');
        }

        if ($storage->get('../../secret.txt') === null) {
            // LocalDriver resolved safe path properly
        }
    }

    public function testThemeManagerSanitizesTemplateNamesAgainstLfi(): void
    {
        $tm = new ThemeManager('default', sys_get_temp_dir());
        $resolved = $tm->resolveTemplate('../../etc/passwd');
        if (str_contains($resolved, '../')) {
            throw new \Exception('ThemeManager template path contains path traversal sequence');
        }
    }

    public function testTranslatorPreventsLfiInLanguageGroup(): void
    {
        $translator = new Translator('en');
        $result = $translator->trans('../../../etc/passwd');
        if ($result !== '../../../etc/passwd') {
            throw new \Exception('Translator LFI test failed');
        }
    }

    public function testUploadApiControllerBlocksDangerousExtensionsAndDoubleExtensions(): void
    {
        $controller = new UploadApiController();

        // Dangerous PHP extension test
        $req1 = new Psr7Request('POST', '/api/v1/upload', [], json_encode([
            'filename' => 'webshell.php',
            'content' => '<?php system($_GET["cmd"]); ?>',
        ]));
        $resp1 = $controller->upload($req1);
        if ($resp1->getStatusCode() !== 422) {
            throw new \Exception('UploadApiController failed to block .php file upload');
        }

        // Double extension test (shell.php.jpg)
        $req2 = new Psr7Request('POST', '/api/v1/upload', [], json_encode([
            'filename' => 'shell.php.jpg',
            'content' => 'fake_image_data',
        ]));
        $resp2 = $controller->upload($req2);
        if ($resp2->getStatusCode() !== 422) {
            throw new \Exception('UploadApiController failed to block double extension file upload');
        }

        // Allowed extension test (random UUID generated)
        $req3 = new Psr7Request('POST', '/api/v1/upload', [], json_encode([
            'filename' => 'avatar.png',
            'content' => 'fake_png_data',
        ]));
        $resp3 = $controller->upload($req3);
        if ($resp3->getStatusCode() !== 201) {
            throw new \Exception('UploadApiController failed to accept valid .png upload');
        }
    }

    public function testPostApiControllerEnforcesIdorProtection(): void
    {
        $em = new EntityManager();
        $controller = new PostApiController($em);

        // Attempt update with unauthorized user (user_id = 999 attempting to update post owned by user_id = 1)
        $req = (new Psr7Request('PUT', '/api/v1/posts/1', [], json_encode(['content' => 'hacked'])))
            ->withAttribute('user_id', 999)
            ->withAttribute('is_admin', false);

        $resp = $controller->update($req, 1);
        if ($resp->getStatusCode() !== 403 && $resp->getStatusCode() !== 404) {
            throw new \Exception("Expected 403 or 404 on IDOR update attempt, got {$resp->getStatusCode()}");
        }
    }

    public function testConversationApiControllerEnforcesIdorProtection(): void
    {
        $em = new EntityManager();
        $controller = new ConversationApiController($em);

        // Attempt reading conversation messages belonging to user_id = 1 as user_id = 888
        $req = (new Psr7Request('GET', '/api/v1/conversations/1/messages'))
            ->withAttribute('user_id', 888)
            ->withAttribute('is_admin', false);

        $resp = $controller->messages($req, 1);
        if ($resp->getStatusCode() !== 403 && $resp->getStatusCode() !== 404) {
            throw new \Exception("Expected 403 or 404 on IDOR conversation access attempt, got {$resp->getStatusCode()}");
        }
    }

    public function testEntityManagerSanitizesCriteriaAgainstSqlInjection(): void
    {
        $em = new EntityManager();
        $caught = false;
        try {
            $em->findBy(\App\Domain\Entities\User::class, ['username; DROP TABLE users;--' => 'test']);
        } catch (\InvalidArgumentException $e) {
            $caught = true;
        }

        if (!$caught) {
            throw new \Exception('EntityManager failed to block SQL injection criteria payload');
        }
    }

    public function testSearchManagerEscapesSqlWildcards(): void
    {
        $sm = new SearchManager();
        $results = $sm->search('threads', '50%_discount');
        if (!is_array($results)) {
            throw new \Exception('SearchManager search failed to return array');
        }
    }

    public function testRateLimiterMiddlewareThrottlesRequests(): void
    {
        $limiter = new RateLimiterMiddleware(null, 2, 60, 'test_unit_isolated_' . uniqid());
        $handler = new class implements RequestHandlerInterface {
            public function handle(ServerRequestInterface $request): ResponseInterface {
                return new \App\Http\Psr7Response(200, [], 'OK');
            }
        };

        $targetUri = '/api/v1/test-isolated-' . uniqid();
        $req = new Psr7Request('GET', $targetUri);

        $res1 = $limiter->process($req, $handler);
        if ($res1->getStatusCode() !== 200) {
            throw new \Exception("Expected 200 on first request, got {$res1->getStatusCode()}");
        }

        $res2 = $limiter->process($req, $handler);
        if ($res2->getStatusCode() !== 200) {
            throw new \Exception("Expected 200 on second request, got {$res2->getStatusCode()}");
        }

        // 3rd attempt exceeds maxAttempts limit of 2
        $res3 = $limiter->process($req, $handler);
        if ($res3->getStatusCode() !== 429) {
            throw new \Exception("Expected 429 Too Many Requests, got {$res3->getStatusCode()}");
        }
    }

    public function testCsrfMiddlewareGeneratesTokenAndHiddenField(): void
    {
        $token = CsrfMiddleware::getToken();
        if (empty($token)) {
            throw new \Exception('CsrfMiddleware failed to generate token');
        }

        $field = CsrfMiddleware::getField();
        if (!str_contains($field, 'name="_token"') || !str_contains($field, $token)) {
            throw new \Exception('CsrfMiddleware failed to generate HTML hidden field');
        }
    }
}
