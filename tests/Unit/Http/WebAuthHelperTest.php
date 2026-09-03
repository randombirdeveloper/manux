<?php

declare(strict_types=1);

namespace Tests\Unit\Http;

use App\Exceptions\UnauthorizedException;
use App\Http\Helpers\WebAuthHelper;
use PHPUnit\Framework\TestCase;

final class WebAuthHelperTest extends TestCase
{
    protected function setUp(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testResolvesIntegerUserIdFromSession(): void
    {
        $_SESSION['user_id'] = 42;
        self::assertSame(42, WebAuthHelper::resolveUserId());
    }

    public function testResolvesNumericStringUserIdFromSession(): void
    {
        $_SESSION['user_id'] = '105';
        self::assertSame(105, WebAuthHelper::resolveUserId());
    }

    public function testMissingUserIdThrowsUnauthorizedException(): void
    {
        $this->expectException(UnauthorizedException::class);
        WebAuthHelper::resolveUserId();
    }

    public function testNonNumericStringUserIdThrowsUnauthorizedException(): void
    {
        $_SESSION['user_id'] = 'invalid_string_id';
        $this->expectException(UnauthorizedException::class);
        WebAuthHelper::resolveUserId();
    }

    public function testZeroUserIdThrowsUnauthorizedException(): void
    {
        $_SESSION['user_id'] = 0;
        $this->expectException(UnauthorizedException::class);
        WebAuthHelper::resolveUserId();
    }

    public function testZeroStringUserIdThrowsUnauthorizedException(): void
    {
        $_SESSION['user_id'] = '0';
        $this->expectException(UnauthorizedException::class);
        WebAuthHelper::resolveUserId();
    }

    public function testNegativeUserIdThrowsUnauthorizedException(): void
    {
        $_SESSION['user_id'] = -10;
        $this->expectException(UnauthorizedException::class);
        WebAuthHelper::resolveUserId();
    }
}
