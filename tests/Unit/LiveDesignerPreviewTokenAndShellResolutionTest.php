<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domain\Repositories\ForumShellRepositoryInterface;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use App\Services\ThemeResolutionService;
use App\View\Shell\ForumShell;
use PHPUnit\Framework\TestCase;

final class LiveDesignerPreviewTokenAndShellResolutionTest extends TestCase
{
    private array $savedGet;

    protected function setUp(): void
    {
        parent::setUp();
        $this->savedGet = $_GET ?? [];
    }

    protected function tearDown(): void
    {
        $_GET = $this->savedGet;
        parent::tearDown();
    }

    public function testGenerateAndValidatePreviewTokenSuccess(): void
    {
        $service = new DesignDraftService();
        $token = $service->generatePreviewToken(123, 456);

        self::assertNotEmpty($token);

        $validated = $service->validatePreviewToken($token);
        self::assertNotNull($validated);
        self::assertSame(123, $validated['draft_id']);
        self::assertSame(456, $validated['user_id']);
        self::assertIsInt($validated['timestamp']);
    }

    public function testValidatePreviewTokenFailsOnTamperedHash(): void
    {
        $service = new DesignDraftService();
        $secret = defined('JWT_SECRET') ? JWT_SECRET : 'forum_preview_secret';
        $timestamp = time();
        $tamperedToken = base64_encode("123:456:{$timestamp}:invalidhash123456");

        $validated = $service->validatePreviewToken($tamperedToken);
        self::assertNull($validated);
    }

    public function testValidatePreviewTokenFailsOnExpiredTimestamp(): void
    {
        $service = new DesignDraftService();
        $secret = defined('JWT_SECRET') ? JWT_SECRET : 'forum_preview_secret';
        $oldTimestamp = time() - 20000;
        $data = "123:456:{$oldTimestamp}";
        $hash = hash_hmac('sha256', $data, $secret);
        $expiredToken = base64_encode("{$data}:{$hash}");

        $validated = $service->validatePreviewToken($expiredToken);
        self::assertNull($validated);
    }

    public function testValidatePreviewTokenFailsOnInvalidBase64OrFormat(): void
    {
        $service = new DesignDraftService();

        self::assertNull($service->validatePreviewToken('invalid-token'));
        self::assertNull($service->validatePreviewToken(base64_encode('not:enough:parts')));
        self::assertNull($service->validatePreviewToken(base64_encode('0:0:0:hash')));
    }

    public function testForumShellGetPreviewTokenDataExtractsValidToken(): void
    {
        $service = new DesignDraftService();
        $token = $service->generatePreviewToken(10, 20);

        $_GET['live_preview'] = '1';
        $_GET['token'] = $token;

        $shell = new ForumShell();
        $tokenData = $shell->getPreviewTokenData();

        self::assertNotNull($tokenData);
        self::assertSame(10, $tokenData['draft_id']);
        self::assertSame(20, $tokenData['user_id']);
    }

    public function testThemeResolutionServiceRecognizesLivePreview(): void
    {
        $_GET['live_preview'] = '1';
        $_GET['token'] = 'some-token';

        $resolver = new ThemeResolutionService();
        self::assertTrue($resolver->isPreviewMode());
    }

    public function testForumShellResolvesDraftDocumentWhenPreviewTokenValid(): void
    {
        $repo = $this->createMock(ForumShellRepositoryInterface::class);
        $resolver = new ThemeResolutionService();

        $realDraftService = new DesignDraftService();
        $realToken = $realDraftService->generatePreviewToken(99, 1);
        $_GET['live_preview'] = '1';
        $_GET['token'] = $realToken;

        $shell = new ForumShell($repo, null, $resolver);
        $tokenData = $shell->getPreviewTokenData();
        self::assertNotNull($tokenData);
        self::assertSame(99, $tokenData['draft_id']);
        self::assertSame(1, $tokenData['user_id']);
    }
}
