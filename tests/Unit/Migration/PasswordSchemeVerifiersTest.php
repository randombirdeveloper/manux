<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Domain\Entities\LegacyUserPassword;
use App\Modules\IdentityAccess\Application\Service\CredentialVerificationService;
use App\Modules\Migration\Infrastructure\Security\MyBbPasswordVerifier;
use App\Modules\Migration\Infrastructure\Security\VBulletin34PasswordVerifier;
use App\Modules\Migration\Infrastructure\Security\VBulletin56PasswordVerifier;
use App\Modules\Migration\Infrastructure\Security\XenForoPasswordVerifier;
use PHPUnit\Framework\TestCase;

final class PasswordSchemeVerifiersTest extends TestCase
{
    public function testMyBbPasswordVerifier(): void
    {
        $verifier = new MyBbPasswordVerifier();
        $this->assertTrue($verifier->supports('mybb'));
        $this->assertTrue($verifier->supports('mybb_18'));

        $salt = 'ab12';
        $plain = 'SecretPassword123';
        $hash = md5(md5($salt) . md5($plain));

        $this->assertTrue($verifier->verify($plain, $hash, $salt));
        $this->assertFalse($verifier->verify('WrongPassword', $hash, $salt));
    }

    public function testVBulletin34PasswordVerifier(): void
    {
        $verifier = new VBulletin34PasswordVerifier();
        $this->assertTrue($verifier->supports('vbulletin34'));
        $this->assertTrue($verifier->supports('vbulletin4'));

        $salt = 'xyz89';
        $plain = 'ForumAdmin2026';
        $hash = md5(md5($plain) . $salt);

        $this->assertTrue($verifier->verify($plain, $hash, $salt));
        $this->assertFalse($verifier->verify('WrongPass', $hash, $salt));
    }

    public function testVBulletin56PasswordVerifier(): void
    {
        $verifier = new VBulletin56PasswordVerifier();
        $this->assertTrue($verifier->supports('vbulletin56'));
        $this->assertTrue($verifier->supports('vbulletin6'));

        $plain = 'ModernVbPass';
        $hash = password_hash($plain, PASSWORD_BCRYPT);

        $this->assertTrue($verifier->verify($plain, $hash, ''));
        $this->assertFalse($verifier->verify('WrongPass', $hash, ''));
    }

    public function testXenForoPasswordVerifier(): void
    {
        $verifier = new XenForoPasswordVerifier();
        $this->assertTrue($verifier->supports('xenforo'));
        $this->assertTrue($verifier->supports('xenforo2'));

        $plain = 'XfUserPassword!';
        $hash = password_hash($plain, PASSWORD_DEFAULT);

        $this->assertTrue($verifier->verify($plain, $hash, ''));
        $this->assertFalse($verifier->verify('WrongPass', $hash, ''));
    }
}
