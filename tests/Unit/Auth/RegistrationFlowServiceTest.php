<?php

declare(strict_types=1);

namespace Tests\Unit\Auth;

use App\Application\Auth\EmailVerificationService;
use App\Application\Auth\PasswordPolicyService;
use App\Application\Auth\RegistrationFlowService;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Cqrs\Outbox\OutboxDispatcher;
use App\Domain\Entities\User;
use App\Exceptions\ValidationException;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Settings\SettingsSchemaManager;
use PHPUnit\Framework\TestCase;

class RegistrationFlowServiceTest extends TestCase
{
    private UserRepositoryInterface $userRepository;
    private PasswordPolicyService $passwordPolicyService;
    private SettingsSchemaManager $settings;
    private SessionAuthenticatorInterface $session;
    private OutboxDispatcher $outboxDispatcher;
    private EmailVerificationService $emailVerificationService;
    private Translator $translator;
    private RegistrationFlowService $service;

    protected function setUp(): void
    {
        parent::setUp();
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION = [];

        $this->userRepository = $this->createMock(UserRepositoryInterface::class);
        $this->userRepository->method('findByUsername')->willReturn(null);
        $this->userRepository->method('findByEmail')->willReturn(null);

        $this->translator = new Translator(__DIR__ . '/../../../app/Modules/IdentityAccess/Resources/lang', 'tr');
        $this->passwordPolicyService = new PasswordPolicyService($this->translator);
        $this->settings = new SettingsSchemaManager();
        $this->session = $this->createMock(SessionAuthenticatorInterface::class);
        $this->outboxDispatcher = $this->createMock(OutboxDispatcher::class);
        $tokenRepo = $this->createMock(\App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface::class);
        $this->emailVerificationService = new EmailVerificationService($tokenRepo, $this->userRepository, null, $this->translator);

        $this->service = new RegistrationFlowService(
            $this->userRepository,
            $this->passwordPolicyService,
            $this->settings,
            $this->session,
            $this->outboxDispatcher,
            $this->emailVerificationService,
            $this->translator
        );
    }

    public function testInitiateFlowGeneratesUniqueId(): void
    {
        $id1 = $this->service->initiateFlow();
        $id2 = $this->service->initiateFlow();

        $this->assertNotEmpty($id1);
        $this->assertNotEmpty($id2);
        $this->assertNotSame($id1, $id2);
    }

    public function testSaveStep1ValidData(): void
    {
        $flowId = $this->service->initiateFlow();
        $flow = $this->service->saveStep1($flowId, 'validuser', 'valid@example.com');

        $this->assertSame('validuser', $flow['username']);
        $this->assertSame('valid@example.com', $flow['email']);
        $this->assertSame(2, $flow['step']);

        $retrieved = $this->service->getFlow($flowId);
        $this->assertNotNull($retrieved);
        $this->assertSame('validuser', $retrieved['username']);
    }

    public function testSaveStep1InvalidEmailThrowsValidationException(): void
    {
        $this->expectException(ValidationException::class);
        $flowId = $this->service->initiateFlow();
        $this->service->saveStep1($flowId, 'validuser', 'invalid-email');
    }

    public function testCompleteRegistrationFailsWithoutStep1(): void
    {
        $this->expectException(ValidationException::class);
        $this->service->completeStep2('non-existent-flow', 'Pass123456!', 'Pass123456!');
    }

    public function testCompleteRegistrationFailsOnPasswordMismatch(): void
    {
        $this->expectException(ValidationException::class);
        $flowId = $this->service->initiateFlow();
        $this->service->saveStep1($flowId, 'validuser', 'valid@example.com');
        $this->service->completeStep2($flowId, 'PasswordOne1!', 'PasswordTwo2!');
    }
}
