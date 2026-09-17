<?php

declare(strict_types=1);

namespace App\Auth;

use App\Domain\Repositories\UserRepositoryInterface as DomainUserRepositoryInterface;
use App\I18n\Translator;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface as IdentityUserRepositoryInterface;

final class GuestIdentityService
{
    private const MIN_LENGTH = 3;
    private const MAX_LENGTH = 30;
    private const NICKNAME_PATTERN = '/^[a-zA-Z0-9\p{L}\p{N}_\-\.]+$/u';
    private const SESSION_KEY = 'guest_nickname';

    private IdentityUserRepositoryInterface|DomainUserRepositoryInterface|null $users;
    private Translator $translator;

    public function __construct(
        IdentityUserRepositoryInterface|DomainUserRepositoryInterface|null $users = null,
        ?Translator $translator = null
    ) {
        $this->users = $users;
        $this->translator = $translator ?? new Translator();
    }

    public function resolveGuestNickname(array $requestBody): ?string
    {
        $fromBody = trim((string)($requestBody['guest_nickname'] ?? ''));
        if ($fromBody !== '') {
            return $fromBody;
        }

        return $this->getStoredNickname();
    }

    public function validateNickname(string $nickname): ValidationResult
    {
        $trimmed = trim($nickname);

        if (mb_strlen($trimmed) < self::MIN_LENGTH) {
            return new ValidationResult(false, $this->translator->trans('auth.guest_nickname_too_short'));
        }

        if (mb_strlen($trimmed) > self::MAX_LENGTH) {
            return new ValidationResult(false, $this->translator->trans('auth.guest_nickname_too_long'));
        }

        if (preg_match(self::NICKNAME_PATTERN, $trimmed) !== 1) {
            return new ValidationResult(false, $this->translator->trans('auth.guest_nickname_invalid'));
        }

        if (!$this->isNicknameAvailable($trimmed)) {
            return new ValidationResult(false, $this->translator->trans('auth.guest_nickname_taken'));
        }

        return new ValidationResult(true);
    }

    public function isNicknameAvailable(string $nickname): bool
    {
        if ($this->users === null) {
            return true;
        }

        $existing = $this->users->findOneBy(['username' => $nickname]);
        return $existing === null;
    }

    public function storeGuestNickname(string $nickname): void
    {
        $this->ensureSession();
        $_SESSION[self::SESSION_KEY] = $nickname;
    }

    public function getStoredNickname(): ?string
    {
        $this->ensureSession();
        $stored = $_SESSION[self::SESSION_KEY] ?? null;
        if ($stored === null || !is_string($stored) || trim($stored) === '') {
            return null;
        }

        return trim($stored);
    }

    public function hasStoredNickname(): bool
    {
        return $this->getStoredNickname() !== null;
    }

    public function clearStoredNickname(): void
    {
        $this->ensureSession();
        unset($_SESSION[self::SESSION_KEY]);
    }

    private function ensureSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        if (!isset($_SESSION)) {
            $_SESSION = [];
        }
    }
}
