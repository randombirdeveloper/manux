<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Entities\User;
use App\I18n\Translator;
use App\Mail\Domain\Contracts\TemplatedMailSenderInterface;
use App\Modules\IdentityAccess\Domain\Repository\EmailVerificationTokenRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Notifications\MailerInterface;

final class EmailVerificationService
{
    public const TTL_SECONDS = 86400;
    public const RESEND_COOLDOWN_SECONDS = 60;

    public function __construct(
        private readonly ?EmailVerificationTokenRepositoryInterface $tokenRepository = null,
        private readonly ?UserRepositoryInterface $userRepository = null,
        private readonly ?MailerInterface $mailer = null,
        private readonly ?Translator $translator = null,
        private readonly ?TemplatedMailSenderInterface $templatedMailSender = null
    ) {
    }

    public function generateToken(User $user): string
    {
        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);

        $this->tokenRepository?->createToken((int)$user->id, $tokenHash, self::TTL_SECONDS);

        $_SESSION['email_verification_last_sent_' . $user->id] = time();

        return $token;
    }

    public function sendVerificationEmail(User $user, string $locale = 'tr'): bool
    {
        $token = $this->generateToken($user);

        $appName = defined('APP_NAME') ? APP_NAME : 'Forum';
        $baseUrl = rtrim((string)($_ENV['APP_URL'] ?? ''), '/');
        if ($baseUrl === '' && function_exists('url')) {
            $baseUrl = url('');
        }

        $verificationUrl = function_exists('route')
            ? route('verification.show', ['token' => $token])
            : $baseUrl . '/dogrulama/' . rawurlencode($token);

        if (!str_starts_with($verificationUrl, 'http://') && !str_starts_with($verificationUrl, 'https://')) {
            $verificationUrl = $baseUrl . (str_starts_with($verificationUrl, '/') ? '' : '/') . $verificationUrl;
        }

        $sender = $this->templatedMailSender ?? (function_exists('app') && app()->has(TemplatedMailSenderInterface::class) ? app(TemplatedMailSenderInterface::class) : null);

        if ($sender !== null) {
            return $sender->send('email_verification', $user->email, [
                'username' => $user->username,
                'app_name' => $appName,
                'verification_url' => $verificationUrl,
                'action_url' => $verificationUrl,
            ], $locale);
        }

        if ($this->mailer === null) {
            return false;
        }

        $subject = $this->trans('mail.verification_subject', ['app_name' => $appName], $locale);
        $body = $this->trans('mail.verification_body', ['app_name' => $appName], $locale) . "\n\n" . $verificationUrl;

        return $this->mailer->send($user->email, $subject, $body);
    }

    public function canResend(int $userId): bool
    {
        return $this->getCooldownRemaining($userId) <= 0;
    }

    public function getCooldownRemaining(int $userId): int
    {
        $lastSent = (int)($_SESSION['email_verification_last_sent_' . $userId] ?? 0);
        if ($lastSent <= 0) {
            return 0;
        }

        $elapsed = time() - $lastSent;
        $remaining = self::RESEND_COOLDOWN_SECONDS - $elapsed;

        return max(0, $remaining);
    }

    public function verifyTokenForView(string $token): array
    {
        if ($this->tokenRepository === null || $this->userRepository === null || trim($token) === '') {
            return ['status' => 'expired_or_invalid', 'user' => null, 'token_id' => null];
        }

        $tokenHash = hash('sha256', $token);
        $record = $this->tokenRepository->findByTokenHash($tokenHash);

        if ($record === null) {
            return ['status' => 'expired_or_invalid', 'user' => null, 'token_id' => null];
        }

        if (!empty($record['used_at'])) {
            return ['status' => 'expired_or_invalid', 'user' => null, 'token_id' => null];
        }

        $expiresAt = strtotime((string)($record['expires_at'] ?? ''));
        if ($expiresAt === false || time() > $expiresAt) {
            return ['status' => 'expired_or_invalid', 'user' => null, 'token_id' => null];
        }

        $user = $this->userRepository->find((int)$record['user_id']);
        if (!$user instanceof User) {
            return ['status' => 'expired_or_invalid', 'user' => null, 'token_id' => null];
        }

        if ($user->isBanned() || $user->isSuspended()) {
            return ['status' => 'forbidden', 'user' => $user, 'token_id' => null];
        }

        if ($user->isEmailVerified()) {
            return ['status' => 'already_verified', 'user' => $user, 'token_id' => null];
        }

        return ['status' => 'valid', 'user' => $user, 'token_id' => (int)$record['id']];
    }

    public function confirmVerification(string $token): array
    {
        $check = $this->verifyTokenForView($token);

        if ($check['status'] !== 'valid') {
            return $check;
        }

        $tokenId = (int)$check['token_id'];
        $user = $check['user'];

        $this->tokenRepository->markAsUsed($tokenId);

        $now = date('Y-m-d H:i:s');
        $user->email_verified_at = $now;
        $user->email_verification_required = 0;
        $user->updated_at = $now;
        $this->userRepository->save($user);

        return ['status' => 'success', 'user' => $user, 'token_id' => $tokenId];
    }

    private function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key, $replace);
        }

        if (function_exists('__')) {
            return (string)__($key, $replace);
        }

        return $key;
    }
}
