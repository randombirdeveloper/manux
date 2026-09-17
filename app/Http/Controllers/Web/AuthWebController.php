<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Application\Auth\AuthenticationFlowService;
use App\Application\Auth\EmailVerificationService;
use App\Application\Auth\PasswordPolicyService;
use App\Application\Auth\RegistrationFlowService;
use App\Application\Auth\RememberLoginService;
use App\Application\Contracts\LoginSecurityInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Auth\PasswordResetManager;
use App\Cqrs\CommandBus;
use App\Cqrs\Commands\Auth\LoginUserCommand;
use App\Cqrs\Commands\Auth\RegisterUserCommand;
use App\Http\Controllers\Web\Auth\EmailVerificationWebController;
use App\Http\Controllers\Web\Auth\LoginWebController;
use App\Http\Controllers\Web\Auth\PasswordResetWebController;
use App\Http\Controllers\Web\Auth\RegisterWebController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\RememberLoginTokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Notifications\MailerInterface;
use App\Settings\SettingsSchemaManager;
use App\View\TemplateEngine;

class AuthWebController
{
    private readonly LoginWebController $loginController;
    private readonly RegisterWebController $registerController;
    private readonly PasswordResetWebController $passwordResetController;
    private readonly EmailVerificationWebController $verificationController;

    public function __construct(
        Translator $translator,
        TemplateEngine $view,
        CommandBus $commandBus,
        SessionAuthenticatorInterface $session,
        ?RegistrationFlowService $registrationFlowService = null,
        ?AuthenticationFlowService $authenticationFlowService = null,
        ?RememberLoginService $rememberLoginService = null,
        ?EmailVerificationService $emailVerificationService = null,
        ?PasswordPolicyService $passwordPolicyService = null,
        ?LoginSecurityInterface $loginSecurity = null,
        ?PasswordResetManager $passwordResetManager = null,
        ?MailerInterface $mailer = null,
        ?SettingsSchemaManager $settings = null,
        ?UserRepositoryInterface $userRepository = null
    ) {
        $container = \App\Core\Container::getInstance();

        $policy = $passwordPolicyService ?? ($container->has(PasswordPolicyService::class) ? $container->get(PasswordPolicyService::class) : new PasswordPolicyService($translator));
        $remember = $rememberLoginService ?? ($container->has(RememberLoginService::class) ? $container->get(RememberLoginService::class) : new RememberLoginService($container->has(RememberLoginTokenRepositoryInterface::class) ? $container->get(RememberLoginTokenRepositoryInterface::class) : null));
        $users = $userRepository ?? ($container->has(UserRepositoryInterface::class) ? $container->get(UserRepositoryInterface::class) : null);
        $verify = $emailVerificationService ?? ($container->has(EmailVerificationService::class) ? $container->get(EmailVerificationService::class) : new EmailVerificationService($container->has(EmailVerificationTokenRepositoryInterface::class) ? $container->get(EmailVerificationTokenRepositoryInterface::class) : null, $users, $mailer, $translator));
        $cfg = $settings ?? ($container->has(SettingsSchemaManager::class) ? $container->get(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $regFlow = $registrationFlowService ?? ($container->has(RegistrationFlowService::class) ? $container->get(RegistrationFlowService::class) : new RegistrationFlowService($users, $policy, $cfg, $session, $container->has(\App\Cqrs\Outbox\OutboxDispatcher::class) ? $container->get(\App\Cqrs\Outbox\OutboxDispatcher::class) : null, $verify, $translator));
        $authFlow = $authenticationFlowService ?? ($container->has(AuthenticationFlowService::class) ? $container->get(AuthenticationFlowService::class) : new AuthenticationFlowService($users, $session, $remember, $loginSecurity, $cfg, $translator));
        $pwdReset = $passwordResetManager ?? ($container->has(PasswordResetManager::class) ? $container->get(PasswordResetManager::class) : null);

        $this->loginController = new LoginWebController($translator, $view, $commandBus, $session, $authFlow, $remember, $loginSecurity, $cfg);
        $this->registerController = new RegisterWebController($translator, $view, $commandBus, $session, $regFlow, $cfg);
        $this->passwordResetController = new PasswordResetWebController($translator, $view, $session, $policy, $remember, $pwdReset, $mailer);
        $this->verificationController = new EmailVerificationWebController($translator, $view, $verify, $users);
    }

    public function showLogin(Psr7Request $request): Psr7Response
    {
        return $this->loginController->showLogin($request);
    }

    public function login(Psr7Request $request): Psr7Response
    {
        return $this->loginController->login($request);
    }

    public function showRegister(Psr7Request $request): Psr7Response
    {
        return $this->registerController->showRegister($request);
    }

    public function showRegisterAccount(Psr7Request $request): Psr7Response
    {
        return $this->registerController->showRegisterAccount($request);
    }

    public function processRegisterAccount(Psr7Request $request): Psr7Response
    {
        return $this->registerController->processRegisterAccount($request);
    }

    public function showRegisterSecurity(Psr7Request $request): Psr7Response
    {
        return $this->registerController->showRegisterSecurity($request);
    }

    public function processRegisterSecurity(Psr7Request $request): Psr7Response
    {
        return $this->registerController->processRegisterSecurity($request);
    }

    public function register(Psr7Request $request): Psr7Response
    {
        return $this->registerController->register($request);
    }

    public function showForgotPassword(Psr7Request $request): Psr7Response
    {
        return $this->passwordResetController->showForgotPassword($request);
    }

    public function forgotPassword(Psr7Request $request): Psr7Response
    {
        return $this->passwordResetController->forgotPassword($request);
    }

    public function showResetPassword(Psr7Request $request): Psr7Response
    {
        return $this->passwordResetController->showResetPassword($request);
    }

    public function resetPassword(Psr7Request $request): Psr7Response
    {
        return $this->passwordResetController->resetPassword($request);
    }

    public function showVerificationNotice(Psr7Request $request): Psr7Response
    {
        return $this->verificationController->showVerificationNotice($request);
    }

    public function resendVerification(Psr7Request $request): Psr7Response
    {
        return $this->verificationController->resendVerification($request);
    }

    public function showVerificationConfirm(Psr7Request $request): Psr7Response
    {
        return $this->verificationController->showVerificationConfirm($request);
    }

    public function confirmVerification(Psr7Request $request): Psr7Response
    {
        return $this->verificationController->confirmVerification($request);
    }

    public function logout(Psr7Request $request): Psr7Response
    {
        return $this->loginController->logout($request);
    }
}
