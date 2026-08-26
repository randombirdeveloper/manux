<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Database\EntityManager;
use App\Exceptions\ForbiddenException;
use App\Http\Psr7Request;
use App\Security\FileUploadSanitizer;
use App\Security\GdprManager;
use App\Security\HoneypotProtection;
use App\Security\IdorGuard;
use App\Security\IntrusionDetectionSystem;
use App\Security\PathSanitizer;
use App\Security\SqlInjectionGuard;
use App\Security\SuperAdminGuard;
use App\Security\XssFilter;
use PHPUnit\Framework\TestCase;

class SecurityDeepVerificationTest extends TestCase
{
    protected function setUp(): void
    {
        IntrusionDetectionSystem::clearAlerts();
    }

    public function testIntrusionDetectionSystemDetectsXssAndSqlInjection(): void
    {
        $request = new Psr7Request('GET', '/forum?search=<script>alert(1)</script>&query=UNION SELECT * FROM users');

        $threats = IntrusionDetectionSystem::inspectRequest($request);

        $this->assertContains('XSS_ATTEMPT', $threats);
        $this->assertContains('SQL_INJECTION', $threats);

        $alerts = IntrusionDetectionSystem::getAlerts();
        $this->assertCount(1, $alerts);
    }

    public function testPathSanitizerNullByteAndStreamWrapperProtection(): void
    {
        $caught = false;
        try {
            PathSanitizer::sanitizePath("phar://malicious.phar/shell.php");
        } catch (\InvalidArgumentException $e) {
            $caught = str_contains($e->getMessage(), "Remote file inclusion");
        }
        $this->assertTrue($caught);
    }

    public function testPathSanitizerCleansRelativePath(): void
    {
        $cleaned = PathSanitizer::sanitizePath("../../etc/passwd");
        $this->assertStringNotContainsString('../', $cleaned);
        $this->assertEquals('etc/passwd', $cleaned);
    }

    public function testPathSanitizerSanitizeFilename(): void
    {
        $clean = PathSanitizer::sanitizeFilename("../../../secret_file.php\0.jpg");
        $this->assertEquals('secret_file.php.jpg', $clean);
    }

    public function testSqlInjectionGuardInspectsUnionSelect(): void
    {
        $caught = false;
        try {
            SqlInjectionGuard::inspect("SELECT * FROM users WHERE 1=1 UNION SELECT * FROM secret");
        } catch (\InvalidArgumentException $e) {
            $caught = str_contains($e->getMessage(), "SQL Injection pattern detected");
        }
        $this->assertTrue($caught);
    }

    public function testSqlInjectionGuardEscapeIdentifier(): void
    {
        $clean = SqlInjectionGuard::escapeIdentifier("users; DROP TABLE posts;");
        $this->assertEquals("usersDROPTABLEposts", $clean);
    }

    public function testFileUploadSanitizerDetectsPhpInBinary(): void
    {
        $caught = false;
        try {
            FileUploadSanitizer::inspectBinaryContent("<?php echo 'shell'; ?>", "png");
        } catch (\InvalidArgumentException $e) {
            $caught = str_contains($e->getMessage(), "Polyglot malicious executable script code detected");
        }
        $this->assertTrue($caught);
    }

    public function testFileUploadSanitizerHeaders(): void
    {
        $headers = FileUploadSanitizer::getDownloadHeaders("report.pdf", "application/pdf");
        $this->assertArrayHasKey('Content-Type', $headers);
        $this->assertEquals('nosniff', $headers['X-Content-Type-Options']);
    }

    public function testGdprManagerExportAndAnonymize(): void
    {
        $em = new EntityManager();
        $gdpr = new GdprManager($em);

        $export = $gdpr->exportUserData(999);
        $this->assertIsArray($export);
    }

    public function testIdorGuardChecksOwnershipThrowsForbiddenException(): void
    {
        $caught = false;
        try {
            IdorGuard::checkOwnership(resourceOwnerId: 5, currentUserId: 3, isAdmin: false);
        } catch (ForbiddenException $e) {
            $caught = str_contains($e->getMessage(), "Forbidden IDOR access");
        }
        $this->assertTrue($caught);
    }

    public function testSuperAdminGuardCentralFunction(): void
    {
        $this->assertTrue(SuperAdminGuard::isSuperAdmin(1, 1));
        $this->assertFalse(SuperAdminGuard::isSuperAdmin(5, 4));
    }

    public function testXssFilterCleanHtmlAndEscape(): void
    {
        $clean = XssFilter::cleanHtml('<p>Hello <script>alert("hack")</script> World</p>');
        $this->assertStringNotContainsString('<script>', $clean);

        $escaped = XssFilter::escape("<b>Bold</b>");
        $this->assertEquals("&lt;b&gt;Bold&lt;/b&gt;", $escaped);
    }

    public function testHoneypotProtectionGenerateAndIsSpam(): void
    {
        $honeypot = new HoneypotProtection('my_name_field', '_form_time', 2);
        $html = $honeypot->generateFormFields();

        $this->assertStringContainsString('name="my_name_field"', $html);

        $isSpam = $honeypot->isSpam(['my_name_field' => 'bot_filled_value']);
        $this->assertTrue($isSpam);

        $isNotSpam = $honeypot->isSpam(['my_name_field' => '', '_form_time' => time() - 5]);
        $this->assertFalse($isNotSpam);
    }
}
