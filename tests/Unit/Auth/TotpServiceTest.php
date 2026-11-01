<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Auth\DefaultTotpGateway;
use App\Auth\TwoFactorManager;
use App\Contracts\Auth\TwoFactorTotpGateway;
use App\Http\Middlewares\TwoFactorMiddleware;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\TwoFactorAuthPlugin\Services\TwoFactorAuthService;
use PHPUnit\Framework\TestCase;
use Psr\Http\Server\RequestHandlerInterface;

class TotpServiceTest extends TestCase
{
    public function testSecretGenerationAndCodeVerification(): void
    {
        $gateway = new DefaultTotpGateway();
        $secret = $gateway->generateSecret();

        $this->assertEquals(16, strlen($secret));
        $this->assertMatchesRegularExpression('/^[A-Z2-7]+$/', $secret);

        $code = $gateway->getCode($secret);
        $this->assertEquals(6, strlen($code));
        $this->assertTrue($gateway->verifyCode($secret, $code));
        $this->assertFalse($gateway->verifyCode($secret, '000000'));

        $codes = $gateway->generateRecoveryCodes();
        $this->assertCount(8, $codes);
    }

    public function testTwoFactorManagerAndDefaultTotpGateway(): void
    {
        $manager = new TwoFactorManager();
        $secret = $manager->generateSecret(16);
        $this->assertSame(16, strlen($secret));
        $url = $manager->getQrCodeUrl('testuser', 'JBSWY3DPEHPK3PXP', 'TestApp');
        $this->assertStringContainsString('otpauth://totp/', $url);
        $this->assertStringContainsString('secret=JBSWY3DPEHPK3PXP', $url);
        $this->assertStringContainsString('issuer=TestApp', $url);
        $codes = $manager->generateRecoveryCodes(8);
        $this->assertCount(8, $codes);

        $gateway = new DefaultTotpGateway();
        self::assertInstanceOf(TwoFactorTotpGateway::class, $gateway);
        self::assertSame(32, strlen($gateway->generateSecret(32)));
        self::assertCount(4, $gateway->generateRecoveryCodes(4));
        self::assertFalse($gateway->verifyCode($secret, 'abc'));
        self::assertFalse($gateway->verifyCode($secret, '12345'));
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
