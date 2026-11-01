<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Domain\Entities\PendingEmailChange;
use App\Domain\Entities\User;
use App\Domain\Repositories\PendingEmailChangeRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\I18n\Translator;
use App\Notifications\MailerInterface;
use App\Security\AuditLoggerInterface;
use App\Settings\SettingsSchemaManager;

final class EmailChangeService
{
    public const TTL_SECONDS = 86400;
    public const RESEND_COOLDOWN_SECONDS = 60;

    private EmailChangeNotifier $notifier;
    private EmailChangeValidator $validator;

    public function __construct(
        private readonly ?PendingEmailChangeRepositoryInterface $pendingRepo = null,
        private readonly ?UserRepositoryInterface $userRepo = null,
        ?MailerInterface $mailer = null,
        ?Translator $translator = null,
        private readonly ?SettingsSchemaManager $settings = null,
        private readonly ?AuditLoggerInterface $auditLogger = null
    ) {
        $this->notifier = new EmailChangeNotifier($mailer, $translator);
        $this->validator = new EmailChangeValidator();
    }

    public function isVerificationRequired(): bool
    {
        $settingsManager = $this->settings ?? (function_exists('app') && app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
        return (bool)$settingsManager->getSetting('email_change_verification_required', true);
    }

    public function requestEmailChange(User $user, string $newEmail, string $currentPassword, string $locale = 'tr'): array
    {
        $newEmail = strtolower(trim($newEmail));
        $validationError = $this->validator->validateRequest($user, $newEmail, $currentPassword, $this->userRepo, $this->notifier, $locale);
        if ($validationError !== null) {
            return [
                'success' => false,
                'error' => $validationError,
            ];
        }

        if (!$this->isVerificationRequired()) {
            $oldEmail = $user->email;
            $user->email = $newEmail;
            $user->email_verified_at = null;
            $user->updated_at = date('Y-m-d H:i:s');
            $this->userRepo?->save($user);

            if (session_status() === PHP_SESSION_ACTIVE || !headers_sent()) {
                if (session_status() !== PHP_SESSION_ACTIVE) {
                    @session_start();
                }
                $_SESSION['email'] = $newEmail;
                if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                    $_SESSION['user']['email'] = $newEmail;
                }
            }

            $this->auditLogger?->log('user.email_changed_direct', (int)$user->id, [
                'old_email' => $oldEmail,
                'new_email' => $newEmail,
            ]);

            return [
                'success' => true,
                'status' => 'updated',
                'message' => $this->notifier->trans('members.email_updated_successfully', [], $locale),
            ];
        }

        $this->pendingRepo?->invalidatePreviousForUser((int)$user->id);

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + self::TTL_SECONDS);

        $pending = new PendingEmailChange([
            'user_id' => (int)$user->id,
            'new_email' => $newEmail,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->pendingRepo?->save($pending);

        $_SESSION['email_change_last_sent_' . $user->id] = time();

        $this->notifier->sendConfirmationEmail($user, $newEmail, $token, $locale);

        $this->auditLogger?->log('user.email_change_requested', (int)$user->id, [
            'new_email' => $newEmail,
        ]);

        return [
            'success' => true,
            'status' => 'pending',
            'pending_email' => $newEmail,
            'message' => $this->notifier->trans('members.email_change_confirmation_sent', ['email' => $newEmail], $locale),
        ];
    }

    public function resendConfirmation(User $user, string $locale = 'tr'): array
    {
        $userId = (int)$user->id;
        if (!$this->canResend($userId)) {
            $remaining = $this->getCooldownRemaining($userId);
            return [
                'success' => false,
                'error' => $this->notifier->trans('members.email_resend_cooldown', ['seconds' => (string)$remaining], $locale),
            ];
        }

        $pending = $this->pendingRepo?->findActiveByUserId($userId);
        if (!$pending instanceof PendingEmailChange) {
            return [
                'success' => false,
                'error' => $this->notifier->trans('members.no_pending_email_change', [], $locale),
            ];
        }

        $this->pendingRepo?->invalidatePreviousForUser($userId);

        $token = bin2hex(random_bytes(32));
        $tokenHash = hash('sha256', $token);
        $expiresAt = date('Y-m-d H:i:s', time() + self::TTL_SECONDS);

        $newPending = new PendingEmailChange([
            'user_id' => $userId,
            'new_email' => $pending->new_email,
            'token_hash' => $tokenHash,
            'expires_at' => $expiresAt,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        $this->pendingRepo?->save($newPending);

        $_SESSION['email_change_last_sent_' . $userId] = time();

        $this->notifier->sendConfirmationEmail($user, $pending->new_email, $token, $locale);

        return [
            'success' => true,
            'message' => $this->notifier->trans('members.email_change_confirmation_sent', ['email' => $pending->new_email], $locale),
        ];
    }

    public function cancelPendingChange(int $userId, string $locale = 'tr'): array
    {
        $this->pendingRepo?->invalidatePreviousForUser($userId);

        return [
            'success' => true,
            'message' => $this->notifier->trans('members.email_change_cancelled', [], $locale),
        ];
    }

    public function getActivePendingChange(int $userId): ?PendingEmailChange
    {
        return $this->pendingRepo?->findActiveByUserId($userId);
    }

    public function canResend(int $userId): bool
    {
        return $this->getCooldownRemaining($userId) <= 0;
    }

    public function getCooldownRemaining(int $userId): int
    {
        $lastSent = (int)($_SESSION['email_change_last_sent_' . $userId] ?? 0);
        if ($lastSent <= 0) {
            return 0;
        }

        $elapsed = time() - $lastSent;
        $remaining = self::RESEND_COOLDOWN_SECONDS - $elapsed;

        return max(0, $remaining);
    }

    public function verifyTokenForView(string $token): array
    {
        return $this->validator->verifyTokenForView($token, $this->pendingRepo, $this->userRepo);
    }

    public function confirmEmailChange(string $token, string $locale = 'tr'): array
    {
        $verification = $this->verifyTokenForView($token);
        if ($verification['status'] !== 'valid') {
            return [
                'success' => false,
                'error' => $this->notifier->trans('members.email_token_invalid_or_expired', [], $locale),
            ];
        }

        $pending = $verification['pending'];
        $user = $verification['user'];

        $existing = $this->userRepo?->findByEmail($pending->new_email);
        if ($existing instanceof User && (int)$existing->id !== (int)$user->id) {
            $this->pendingRepo?->markAsUsed((int)$pending->id);
            return [
                'success' => false,
                'error' => $this->notifier->trans('validation.email_taken', [], $locale),
            ];
        }

        $oldEmail = $user->email;
        $user->email = $pending->new_email;
        $user->email_verified_at = date('Y-m-d H:i:s');
        $user->updated_at = date('Y-m-d H:i:s');
        $this->userRepo?->save($user);

        $this->pendingRepo?->markAsUsed((int)$pending->id);

        if (session_status() === PHP_SESSION_ACTIVE || !headers_sent()) {
            if (session_status() !== PHP_SESSION_ACTIVE) {
                @session_start();
            }
            if ((int)($_SESSION['user_id'] ?? 0) === (int)$user->id) {
                $_SESSION['email'] = $user->email;
                if (isset($_SESSION['user']) && is_array($_SESSION['user'])) {
                    $_SESSION['user']['email'] = $user->email;
                }
            }
        }

        $this->auditLogger?->log('user.email_changed_verified', (int)$user->id, [
            'old_email' => $oldEmail,
            'new_email' => $user->email,
        ]);

        return [
            'success' => true,
            'new_email' => $user->email,
            'message' => $this->notifier->trans('members.email_verified_and_updated', [], $locale),
        ];
    }
}
