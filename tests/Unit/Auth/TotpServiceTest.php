<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use PHPUnit\Framework\TestCase;
use App\Auth\TotpService;
use App\Http\Middlewares\TwoFactorMiddleware;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;
use App\Http\Psr7Request;
use Psr\Http\Server\RequestHandlerInterface;
use App\Http\Psr7Response;

class TotpServiceTest extends TestCase
{
    public function testSecretGenerationAndQrCodeUrl(): void
    {
        $service = new TotpService();
        $secret = $service->generateSecret();

        $this->assertEquals(16, strlen($secret));

        $qrUrl = $service->getQrCodeUrl('ForumApp', 'user@example.com', $secret);
        $this->assertStringContainsString('otpauth://totp/ForumApp:user%40example.com', $qrUrl);
        $this->assertStringContainsString('secret=' . $secret, $qrUrl);

        $codes = $service->generateRecoveryCodes();
        $this->assertCount(8, $codes);
    }

    public function testTwoFactorMiddlewareRejectsUnverifiedUser(): void
    {
        $twoFactorService = $this->createMock(TwoFactorAuthService::class);
        $twoFactorService->method('isEnabled')->willReturn(true);

        $middleware = new TwoFactorMiddleware($twoFactorService);
        $request = (new Psr7Request('GET', route_path('admin.dashboard')))->withAttribute('auth_user_id', 1);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->never())->method('handle');

        $response = $middleware->process($request, $handler);
        $this->assertEquals(403, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        $this->assertTrue($body['2fa_required']);
    }

    public function testTwoFactorMiddlewarePassesVerifiedUser(): void
    {
        $twoFactorService = $this->createMock(TwoFactorAuthService::class);
        $twoFactorService->method('isEnabled')->willReturn(true);

        $middleware = new TwoFactorMiddleware($twoFactorService);
        $request = (new Psr7Request('GET', route_path('admin.dashboard')))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('2fa_verified', true);

        $handler = $this->createMock(RequestHandlerInterface::class);
        $handler->expects($this->once())->method('handle')->willReturn(new Psr7Response(200));

        $response = $middleware->process($request, $handler);
        $this->assertEquals(200, $response->getStatusCode());
    }
}
