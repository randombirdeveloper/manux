<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Database\EntityManager;
use App\Exceptions\ForbiddenException;
use App\Http\Controllers\Api\V1\UploadApiController;
use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Psr7Request;
use App\Security\FileUploadSanitizer;
use App\Security\IdorGuard;
use App\Security\IntrusionDetectionSystem;
use App\Security\PathSanitizer;
use App\Security\SqlInjectionGuard;
use InvalidArgumentException;
use Psr\Http\Server\RequestHandlerInterface;
use Psr\Http\Message\ResponseInterface;

class AdvancedSecurityHardeningTest extends TestCase
{
    public function testSqlInjectionGuardBlocksCommentAndUnionEvasion(): void
    {
        
        $caught = false;
        try {
            SqlInjectionGuard::inspect("admin' --");
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }
        self::assertTrue($caught);

        
        $caught2 = false;
        try {
            SqlInjectionGuard::inspect("1 UNION SELECT username, password FROM users");
        } catch (InvalidArgumentException $e) {
            $caught2 = true;
        }
        self::assertTrue($caught2);

        
        $caught3 = false;
        try {
            SqlInjectionGuard::inspect("1; DROP TABLE users;");
        } catch (InvalidArgumentException $e) {
            $caught3 = true;
        }
        self::assertTrue($caught3);

        
        $caught4 = false;
        try {
            SqlInjectionGuard::inspect("1 AND SLEEP(5)");
        } catch (InvalidArgumentException $e) {
            $caught4 = true;
        }
        self::assertTrue($caught4);
    }

    public function testPathSanitizerBlocksStreamWrappersAndRfi(): void
    {
        $wrappers = ['php://input', 'phar://evil.phar/file', 'data://text/plain;base64,123', 'http://attacker.com/shell.php'];

        foreach ($wrappers as $w) {
            $caught = false;
            try {
                PathSanitizer::sanitizePath($w);
            } catch (InvalidArgumentException $e) {
                $caught = true;
            }
            self::assertTrue($caught, $w);
        }
    }

    public function testFileUploadSanitizerDetectsPolyglotPhpInImages(): void
    {
        $polyglotImage = "\x89PNG\x0d\x0a\x1a\x0a" . "some binary image data <?php system('id'); ?> trailing binary";

        $caught = false;
        try {
            FileUploadSanitizer::inspectBinaryContent($polyglotImage, 'png');
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }

        self::assertTrue($caught);
    }

    public function testIdorGuardEnforcesResourceOwnershipAndRoleAccess(): void
    {
        
        IdorGuard::checkOwnership(10, 10, false);
        self::assertTrue(true);

        
        IdorGuard::checkOwnership(10, 99, true);
        self::assertTrue(true);

        
        $caught = false;
        try {
            IdorGuard::checkOwnership(10, 20, false, 'Post');
        } catch (ForbiddenException $e) {
            $caught = true;
        }

        self::assertTrue($caught);
    }

    public function testIntrusionDetectionSystemDetectsThreatPayloads(): void
    {
        IntrusionDetectionSystem::clearAlerts();

        $req = new Psr7Request('POST', '/api/v1/search?q=<script>alert(1)</script>', [], json_encode([
            'query' => "1 UNION SELECT * FROM users",
            'path' => "../../etc/passwd",
        ]));

        $threats = IntrusionDetectionSystem::inspectRequest($req);

        self::assertContains('XSS_ATTEMPT', $threats);
        self::assertContains('SQL_INJECTION', $threats);
        self::assertContains('PATH_TRAVERSAL_RFI', $threats);

        $alerts = IntrusionDetectionSystem::getAlerts();
        self::assertCount(1, $alerts);
    }

    public function testCsrfMiddlewareRejectsMismatchedOriginHeader(): void
    {
        $middleware = new CsrfMiddleware();
        $handler = new class implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): ResponseInterface {
                return new \App\Http\Psr7Response(200, [], 'OK');
            }
        };

        
        $req = (new Psr7Request('POST', '/api/v1/posts'))
            ->withHeader('Host', 'localhost')
            ->withHeader('Origin', 'http://evil.com')
            ->withHeader('X-CSRF-Token', CsrfMiddleware::getToken());

        $resp = $middleware->process($req, $handler);
        self::assertSame(403, $resp->getStatusCode());
    }
}
