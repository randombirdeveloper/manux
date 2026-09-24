<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Auth\EmailVerificationManager;
use App\Auth\PasswordResetManager;
use App\Auth\PersonalAccessToken;
use App\Auth\TwoFactorManager;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\User;
use App\Domain\Entities\Role;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use Tests\Fixtures\MailerFake;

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
        $memberRole = new Role();
        $memberRole->name = 'Member';
        $memberRole->slug = 'member';
        $memberRole->code = 'member';
        $this->em->save($memberRole);
        $this->translator = new Translator();
    }

    public function testRegistrationLoginPasswordResetFlow(): void
    {
        $this->setUp();
        $mailer = new MailerFake();
        $controller = new AuthApiController(
            new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em),
            $this->translator,
            new TwoFactorManager(),
            new PersonalAccessToken(new \App\Infrastructure\Persistence\EntityManagerTokenRepository($this->em)),
            new PasswordResetManager(new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabasePasswordResetRepository($this->em), new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em)),
            $mailer
        );

        
        $regReq = new Psr7Request('POST', route_path('api.v1.post.auth.register'), [], json_encode([
            'username' => 'authuser',
            'email' => 'authuser@example.com',
            'password' => 'secret123',
        ]));
        $regRes = $controller->register($regReq);
        $this->assertTrue($regRes->getStatusCode() === 201, 'Registration should return 201 Created');

        
        $loginReq = new Psr7Request('POST', route_path('api.v1.post.auth.login'), [], json_encode([
            'email' => 'authuser@example.com',
            'password' => 'secret123',
        ]));
        $loginRes = $controller->login($loginReq);
        $this->assertTrue($loginRes->getStatusCode() === 200, 'Login should return 200 OK');

        
        $forgotReq = new Psr7Request('POST', route_path('api.v1.post.auth.forgot.password'), [], json_encode([
            'email' => 'authuser@example.com',
        ]));
        $forgotRes = $controller->forgotPassword($forgotReq);
        $this->assertTrue($forgotRes->getStatusCode() === 200, 'Forgot password should return 200 OK');
        $forgotBody = json_decode((string)$forgotRes->getBody(), true);
        $this->assertArrayNotHasKey('reset_token', $forgotBody['data']);
        $this->assertCount(1, $mailer->messages);
        preg_match('/token=([a-f0-9]+)/', $mailer->messages[0]['body'], $matches);
        $token = $matches[1] ?? null;
        $this->assertNotNull($token);

        
        $resetReq = new Psr7Request('POST', route_path('api.v1.post.auth.reset.password'), [], json_encode([
            'token' => $token,
            'password' => 'newsecret456',
        ]));
        $resetRes = $controller->resetPassword($resetReq);
        $this->assertTrue($resetRes->getStatusCode() === 200, 'Reset password should return 200 OK');

        $reusedResetRes = $controller->resetPassword($resetReq);
        $this->assertSame(400, $reusedResetRes->getStatusCode());

        
        $newLoginReq = new Psr7Request('POST', route_path('api.v1.post.auth.login'), [], json_encode([
            'email' => 'authuser@example.com',
            'password' => 'newsecret456',
        ]));
        $newLoginRes = $controller->login($newLoginReq);
        $this->assertTrue($newLoginRes->getStatusCode() === 200, 'Login with new password should succeed');
    }

    public function testForgotPasswordDoesNotRevealWhetherAccountExists(): void
    {
        $mailer = new MailerFake();
        $controller = new AuthApiController(
            new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em),
            $this->translator,
            null,
            null,
            new PasswordResetManager(new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabasePasswordResetRepository($this->em), new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em)),
            $mailer
        );
        $request = new Psr7Request('POST', route_path('api.v1.post.auth.forgot.password'), [], json_encode([
            'email' => 'missing-account@example.test',
        ]));

        $response = $controller->forgotPassword($request);
        $payload = json_decode((string)$response->getBody(), true);

        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame($this->translator->trans('messages.password_reset_sent'), $payload['data']['message']);
        $this->assertSame([], $mailer->messages);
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

        $mgr = new EmailVerificationManager(new \App\Infrastructure\Persistence\EntityManagerUserRepository($this->em));
        $token = $mgr->generateVerificationToken($user);
        $this->assertTrue(strlen($token) === 32, 'Verification token length should be 32 hex chars');

        $verified = $mgr->verifyEmail($token);
        $this->assertTrue($verified === true, 'Email verification should succeed');

        $updatedUser = $this->em->find(User::class, $user->id);
        $this->assertTrue($updatedUser->is_active === true, 'User is_active should be true after email verification');
    }
}
