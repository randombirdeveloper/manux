<?php

declare(strict_types=1);

namespace App\Application\Auth;

use App\Modules\IdentityAccess\Domain\Repository\RememberLoginTokenRepositoryInterface;

final class RememberLoginService
{
    public const COOKIE_NAME = 'remember_token';
    public const TTL_SECONDS = 2592000;

    public function __construct(
        private readonly ?RememberLoginTokenRepositoryInterface $repository = null
    ) {
    }

    public function createRememberToken(int $userId, ?string $userAgent = null, ?string $ipAddress = null): string
    {
        $selector = bin2hex(random_bytes(16));
        $secret = bin2hex(random_bytes(32));
        $secretHash = hash('sha256', $secret);

        $this->repository?->createToken($userId, $selector, $secretHash, self::TTL_SECONDS, $userAgent, $ipAddress);

        return $selector . ':' . $secret;
    }

    public function setCookie(string $token): void
    {
        $expires = time() + self::TTL_SECONDS;
        $isSecure = function_exists('is_https') ? is_https() : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443));

        setcookie(self::COOKIE_NAME, $token, [
            'expires' => $expires,
            'path' => '/',
            'domain' => '',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        $_COOKIE[self::COOKIE_NAME] = $token;
    }

    public function clearCookie(): void
    {
        $isSecure = function_exists('is_https') ? is_https() : ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443));

        setcookie(self::COOKIE_NAME, '', [
            'expires' => time() - 3600,
            'path' => '/',
            'domain' => '',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        unset($_COOKIE[self::COOKIE_NAME]);
    }

    public function validateAndRotateToken(string $cookieValue, ?string $userAgent = null, ?string $ipAddress = null): ?int
    {
        $parts = explode(':', $cookieValue, 2);
        if (count($parts) !== 2) {
            $this->clearCookie();
            return null;
        }

        [$selector, $secret] = $parts;
        if ($selector === '' || $secret === '') {
            $this->clearCookie();
            return null;
        }

        if ($this->repository === null) {
            $this->clearCookie();
            return null;
        }

        $record = $this->repository->findBySelector($selector);
        if ($record === null) {
            $this->clearCookie();
            return null;
        }

        $expiresAt = strtotime((string)($record['expires_at'] ?? ''));
        if ($expiresAt === false || time() > $expiresAt) {
            $this->repository->deleteBySelector($selector);
            $this->clearCookie();
            return null;
        }

        $providedHash = hash('sha256', $secret);
        if (!hash_equals((string)$record['secret_hash'], $providedHash)) {
            $this->repository->deleteBySelector($selector);
            if (!empty($record['user_id'])) {
                $this->repository->deleteByUserId((int)$record['user_id']);
            }
            $this->clearCookie();
            return null;
        }

        $newSecret = bin2hex(random_bytes(32));
        $newSecretHash = hash('sha256', $newSecret);
        $this->repository->updateToken((int)$record['id'], $newSecretHash, self::TTL_SECONDS);

        $newCookieValue = $selector . ':' . $newSecret;
        $this->setCookie($newCookieValue);

        return (int)$record['user_id'];
    }

    public function revokeCurrentDevice(?string $cookieValue = null): void
    {
        $cookieValue ??= (string)($_COOKIE[self::COOKIE_NAME] ?? '');
        if ($cookieValue !== '') {
            $parts = explode(':', $cookieValue, 2);
            if (!empty($parts[0])) {
                $this->repository?->deleteBySelector($parts[0]);
            }
        }
        $this->clearCookie();
    }

    public function revokeAllForUser(int $userId): void
    {
        $this->repository?->deleteByUserId($userId);
        $this->clearCookie();
    }
}
