<?php

declare(strict_types=1);

namespace Tests\Unit;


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
        // Comment evasion
        $caught = false;
        try {
            SqlInjectionGuard::inspect("admin' --");
        } catch (InvalidArgumentException $e) {
            $caught = true;
        }
        if (!$caught) {
            throw new \Exception('SqlInjectionGuard failed to catch comment evasion');
        }

        // UNION SELECT evasion
        $caught2 = false;
        try {
            SqlInjectionGuard::inspect("1 UNION SELECT username, password FROM users");
        } catch (InvalidArgumentException $e) {
            $caught2 = true;
        }
        if (!$caught2) {
            throw new \Exception('SqlInjectionGuard failed to catch UNION SELECT payload');
        }

        // Stacked Query
        $caught3 = false;
        try {
            SqlInjectionGuard::inspect("1; DROP TABLE users;");
        } catch (InvalidArgumentException $e) {
            $caught3 = true;
        }
        if (!$caught3) {
            throw new \Exception('SqlInjectionGuard failed to catch stacked DROP TABLE query');
        }

        // Time-based blind injection
        $caught4 = false;
        try {
            SqlInjectionGuard::inspect("1 AND SLEEP(5)");
        } catch (InvalidArgumentException $e) {
            $caught4 = true;
        }
        if (!$caught4) {
            throw new \Exception('SqlInjectionGuard failed to catch SLEEP() time-based injection');
        }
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
            if (!$caught) {
                throw new \Exception("PathSanitizer failed to block stream wrapper / RFI: {$w}");
            }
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

        if (!$caught) {
            throw new \Exception('FileUploadSanitizer failed to detect embedded PHP code in image binary');
        }
    }

    public function testIdorGuardEnforcesResourceOwnershipAndRoleAccess(): void
    {
        // Owner access -> PASS
        IdorGuard::checkOwnership(10, 10, false);

        // Admin access -> PASS
        IdorGuard::checkOwnership(10, 99, true);

        // Unauthorized user access -> ForbiddenException
        $caught = false;
        try {
            IdorGuard::checkOwnership(10, 20, false, 'Post');
        } catch (ForbiddenException $e) {
            $caught = true;
        }

        if (!$caught) {
            throw new \Exception('IdorGuard failed to block unauthorized user IDOR access');
        }
    }

    public function testIntrusionDetectionSystemDetectsThreatPayloads(): void
    {
        IntrusionDetectionSystem::clearAlerts();

        $req = new Psr7Request('POST', '/api/v1/search?q=<script>alert(1)</script>', [], json_encode([
            'query' => "1 UNION SELECT * FROM users",
            'path' => "../../etc/passwd",
        ]));

        $threats = IntrusionDetectionSystem::inspectRequest($req);

        if (!in_array('XSS_ATTEMPT', $threats, true) || !in_array('SQL_INJECTION', $threats, true) || !in_array('PATH_TRAVERSAL_RFI', $threats, true)) {
            throw new \Exception('IntrusionDetectionSystem failed to identify all threat vectors');
        }

        $alerts = IntrusionDetectionSystem::getAlerts();
        if (count($alerts) !== 1) {
            throw new \Exception('IntrusionDetectionSystem failed to record threat alert');
        }
    }

    public function testCsrfMiddlewareRejectsMismatchedOriginHeader(): void
    {
        $middleware = new CsrfMiddleware();
        $handler = new class implements RequestHandlerInterface {
            public function handle(\Psr\Http\Message\ServerRequestInterface $request): ResponseInterface {
                return new \App\Http\Psr7Response(200, [], 'OK');
            }
        };

        // Cross-origin request attempt (Origin: http://evil.com vs Host: localhost)
        $req = (new Psr7Request('POST', '/api/v1/posts'))
            ->withHeader('Host', 'localhost')
            ->withHeader('Origin', 'http://evil.com')
            ->withHeader('X-CSRF-Token', CsrfMiddleware::getToken());

        $resp = $middleware->process($req, $handler);
        if ($resp->getStatusCode() !== 403) {
            throw new \Exception("Expected 403 Forbidden on CSRF Origin mismatch, got {$resp->getStatusCode()}");
        }
    }
}
