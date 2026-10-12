<?php

declare(strict_types=1);

namespace App\Plugins\SecurityEnhancementsPlugin\Services;

use App\Application\Contracts\LoginSecurityInterface;
use App\Domain\Entities\SecurityLoginAttempt;
use App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface;
use Throwable;

final class LoginSecurityService implements LoginSecurityInterface
{
    public function __construct(
        private readonly LoginSecurityRepositoryInterface $repository,
        private readonly int $maxSessions = 5
    ) {
    }

    public function inspect(string $email, string $ipAddress): array
    {
        try {
            $hash = $this->emailHash($email);
            $since = date('Y-m-d H:i:s', strtotime('-15 minutes'));
            $attempts = $this->repository->getRecentFailedAttempts($hash, $ipAddress, $since);
            $failures = count($attempts);
            $delay = $failures === 0 ? 0 : max(2, min(60, 2 ** min(5, $failures - 1)));
            $lastAttempt = isset($attempts[0]) ? strtotime((string)$attempts[0]) : false;
            $remaining = $lastAttempt === false ? 0 : max(0, $delay - (time() - $lastAttempt));
            return ['retry_after' => $remaining, 'captcha_required' => $failures >= 3, 'failures' => $failures];
        } catch (Throwable $e) {
            error_log('[LoginSecurityService] checkAttempt error: ' . $e->getMessage());
            return ['retry_after' => 0, 'captcha_required' => false, 'failures' => 0];
        }
    }

    public function recordAttempt(string $email, string $ipAddress, string $userAgent, bool $successful, ?int $userId = null, string $country = '', string $city = ''): void
    {
        try {
            $attempt = new SecurityLoginAttempt();
            $attempt->email_hash = $this->emailHash($email);
            $attempt->ip_address = $ipAddress;
            $attempt->user_id = $userId;
            $attempt->location_country = $country;
            $attempt->location_city = $city;
            $attempt->was_successful = $successful ? 1 : 0;
            $attempt->created_at = date('Y-m-d H:i:s');

            $this->repository->recordAttempt($attempt);

            if (!$successful || $userId === null) {
                return;
            }
            $this->recordSession($userId, $ipAddress, $userAgent, $country, $city);
            $this->recordAnomaly($userId, $ipAddress, $country);
        } catch (Throwable $exception) {
            error_log('[LoginSecurityService] recordAttempt error: ' . $exception->getMessage());
        }
    }

    public function sessions(int $userId): array
    {
        try {
            return $this->repository->getSessions($userId);
        } catch (Throwable $e) {
            error_log('[LoginSecurityService] sessions error: ' . $e->getMessage());
            return [];
        }
    }

    public function revokeSession(int $userId, string $sessionHash): bool
    {
        try {
            return $this->repository->revokeSession($userId, $sessionHash);
        } catch (Throwable $e) {
            error_log('[LoginSecurityService] revokeSession error: ' . $e->getMessage());
            return false;
        }
    }

    public function currentSessionRevoked(int $userId): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') {
            return false;
        }
        try {
            $sessionHash = hash('sha256', (string)(session_id() ?: ''));
            return $this->repository->currentSessionRevoked($userId, $sessionHash);
        } catch (Throwable $e) {
            error_log('[LoginSecurityService] currentSessionRevoked error: ' . $e->getMessage());
            return false;
        }
    }

    private function recordSession(int $userId, string $ipAddress, string $userAgent, string $country, string $city): void
    {
        $rawSession = session_status() === PHP_SESSION_ACTIVE && session_id() !== '' ? (string)session_id() : random_bytes(32);
        $sessionHash = hash('sha256', $rawSession);

        $this->repository->upsertSession($userId, $sessionHash, $ipAddress, $userAgent, $country, $city);

        $active = $this->sessions($userId);
        foreach (array_slice(array_filter($active, static fn (array $session): bool => $session['revoked_at'] === null), $this->maxSessions) as $session) {
            $this->revokeSession($userId, (string)$session['session_hash']);
        }
    }

    private function recordAnomaly(int $userId, string $ipAddress, string $country): void
    {
        $previous = $this->repository->findPreviousSuccessfulAttempt($userId);
        if ($previous === null) {
            return;
        }

        $prevCountry = $previous->location_country ?: ($previous->country ?? '');
        if ($previous->ip_address === $ipAddress && $prevCountry === $country) {
            return;
        }

        $this->repository->recordLoginAnomalyAudit($userId, $previous->ip_address, $ipAddress, $prevCountry, $country);
    }

    private function emailHash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }
}
