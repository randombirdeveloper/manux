<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Application\Auth\PasswordPolicyService;
use App\I18n\Translator;
use PHPUnit\Framework\TestCase;

class PasswordPolicyServiceTest extends TestCase
{
    private PasswordPolicyService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $translator = new Translator(__DIR__ . '/../../../app/Modules/IdentityAccess/Resources/lang', 'tr');
        $this->service = new PasswordPolicyService($translator);
    }

    public function testValidPassword(): void
    {
        $errors = $this->service->validate('StrongPassword123!', 'StrongPassword123!');
        $this->assertEmpty($errors);
        $this->assertTrue($this->service->isValid('StrongPassword123!', 'StrongPassword123!'));
    }

    public function testPasswordTooShort(): void
    {
        $errors = $this->service->validate('short', 'short');
        $this->assertArrayHasKey('password', $errors);
        $this->assertFalse($this->service->isValid('short', 'short'));
    }

    public function testPasswordConfirmationMismatch(): void
    {
        $errors = $this->service->validate('ValidPass123', 'DifferentPass456');
        $this->assertArrayHasKey('password_confirmation', $errors);
        $this->assertFalse($this->service->isValid('ValidPass123', 'DifferentPass456'));
    }
}
