<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Auth\EmailVerificationManager;
use App\Auth\PasswordResetManager;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;

class AuthFlowTest extends TestCase
{
    private EntityManager $em;
    private Translator $translator;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
        $this->translator = new Translator();
    }

    public function testRegistrationLoginPasswordResetFlow(): void
    {
        $this->setUp();
        $controller = new AuthApiController($this->em, $this->translator);

        // 1. Register User
        $regReq = new Psr7Request('POST', '/api/v1/auth/register', [], json_encode([
            'username' => 'authuser',
            'email' => 'authuser@example.com',
            'password' => 'secret123',
        ]));
        $regRes = $controller->register($regReq);
        assert($regRes->getStatusCode() === 201, 'Registration should return 201 Created');

        // 2. Login User
        $loginReq = new Psr7Request('POST', '/api/v1/auth/login', [], json_encode([
            'email' => 'authuser@example.com',
            'password' => 'secret123',
        ]));
        $loginRes = $controller->login($loginReq);
        assert($loginRes->getStatusCode() === 200, 'Login should return 200 OK');

        // 3. Password Reset Request
        $forgotReq = new Psr7Request('POST', '/api/v1/auth/forgot-password', [], json_encode([
            'email' => 'authuser@example.com',
        ]));
        $forgotRes = $controller->forgotPassword($forgotReq);
        assert($forgotRes->getStatusCode() === 200, 'Forgot password should return 200 OK');
        $forgotBody = json_decode((string)$forgotRes->getBody(), true);
        $token = $forgotBody['data']['reset_token'] ?? null;
        assert($token !== null, 'Reset token should be returned');

        // 4. Perform Password Reset
        $resetReq = new Psr7Request('POST', '/api/v1/auth/reset-password', [], json_encode([
            'token' => $token,
            'password' => 'newsecret456',
        ]));
        $resetRes = $controller->resetPassword($resetReq);
        assert($resetRes->getStatusCode() === 200, 'Reset password should return 200 OK');

        // 5. Login with new password
        $newLoginReq = new Psr7Request('POST', '/api/v1/auth/login', [], json_encode([
            'email' => 'authuser@example.com',
            'password' => 'newsecret456',
        ]));
        $newLoginRes = $controller->login($newLoginReq);
        assert($newLoginRes->getStatusCode() === 200, 'Login with new password should succeed');
    }

    public function testEmailVerificationManager(): void
    {
        $this->setUp();
        $user = new User();
        $user->username = 'verifuser';
        $user->email = 'verif@example.com';
        $user->password_hash = '123';
        $user->is_active = false;
        $this->em->save($user);

        $mgr = new EmailVerificationManager($this->em);
        $token = $mgr->generateVerificationToken($user);
        assert(strlen($token) === 32, 'Verification token length should be 32 hex chars');

        $verified = $mgr->verifyEmail($token);
        assert($verified === true, 'Email verification should succeed');

        $updatedUser = $this->em->find(User::class, $user->id);
        assert($updatedUser->is_active === true, 'User is_active should be true after email verification');
    }
}
