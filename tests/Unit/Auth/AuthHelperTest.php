<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Http\Controllers\Web\Auth\AuthHelper;
use PHPUnit\Framework\TestCase;

final class AuthHelperTest extends TestCase
{
    public function testSanitizeReturnToWithValidRelativePath(): void
    {
        $result = AuthHelper::sanitizeReturnTo('/akis');
        self::assertSame('/akis', $result);
    }

    public function testSanitizeReturnToWithQueryAndFragment(): void
    {
        $result = AuthHelper::sanitizeReturnTo('/threads/1?page=2#reply-editor');
        self::assertSame('/threads/1?page=2#reply-editor', $result);
    }

    public function testSanitizeReturnToWithFullHttpUrl(): void
    {
        $result = AuthHelper::sanitizeReturnTo('http://localhost:8083/akis?source=all');
        self::assertSame('/akis?source=all', $result);
    }

    public function testSanitizeReturnToWithFullHttpsUrl(): void
    {
        $result = AuthHelper::sanitizeReturnTo('https://forum.example.com/kategori/genel');
        self::assertSame('/kategori/genel', $result);
    }

    public function testSanitizeReturnToRejectsProtocolRelativeUrl(): void
    {
        $result = AuthHelper::sanitizeReturnTo('//evil.com/phishing');
        self::assertSame('', $result);
    }

    public function testSanitizeReturnToRejectsBackslashUrl(): void
    {
        $result = AuthHelper::sanitizeReturnTo('/\\evil.com');
        self::assertSame('', $result);
    }

    public function testSanitizeReturnToRejectsControlCharacters(): void
    {
        $result = AuthHelper::sanitizeReturnTo("/akis\r\nSet-Cookie: evil=1");
        self::assertSame('', $result);
    }

    public function testSanitizeReturnToRejectsDisallowedAuthRoutes(): void
    {
        $result = AuthHelper::sanitizeReturnTo('/giris');
        self::assertSame('', $result);

        $loginResult = AuthHelper::sanitizeReturnTo('/login');
        self::assertSame('', $loginResult);

        $logoutResult = AuthHelper::sanitizeReturnTo('/logout');
        self::assertSame('', $logoutResult);
    }

    public function testSanitizeReturnToRejectsEmptyOrInvalid(): void
    {
        self::assertSame('', AuthHelper::sanitizeReturnTo(''));
        self::assertSame('', AuthHelper::sanitizeReturnTo('javascript:alert(1)'));
    }

    public function testIsAlreadyLoggedInWithSessionSuperglobal(): void
    {
        $_SESSION['user_id'] = 42;
        $session = $this->createMock(SessionAuthenticatorInterface::class);

        self::assertTrue(AuthHelper::isAlreadyLoggedIn($session));

        $_SESSION['user_id'] = null;
        unset($_SESSION['user_id']);

        self::assertFalse(AuthHelper::isAlreadyLoggedIn($session));
    }
}
