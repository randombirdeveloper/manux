<?php

declare(strict_types=1);

namespace App\Plugins\SecurityEnhancementsPlugin\Services;

use App\Application\Contracts\LoginSecurityInterface;
use App\Database\Connection;
use PDO;
use Throwable;

final class LoginSecurityService implements LoginSecurityInterface
{
    public function __construct(private readonly Connection $connection, private readonly int $maxSessions = 5)
    {
    }

    public function inspect(string $email, string $ipAddress): array
    {
        try {
            $hash = $this->emailHash($email);
            $since = date('Y-m-d H:i:s', strtotime('-15 minutes'));
            $statement = $this->connection->getPdo()->prepare('SELECT created_at FROM security_login_attempts WHERE email_hash = :email_hash AND ip_address = :ip_address AND was_successful = 0 AND created_at >= :since ORDER BY id DESC');
            $statement?->execute(['email_hash' => $hash, 'ip_address' => $ipAddress, 'since' => $since]);
            $attempts = $statement?->fetchAll(PDO::FETCH_COLUMN) ?: [];
            $failures = count($attempts);
            $delay = $failures === 0 ? 0 : min(60, 2 ** min(5, $failures - 1));
            $lastAttempt = isset($attempts[0]) ? strtotime((string)$attempts[0]) : false;
            $remaining = $lastAttempt === false ? 0 : max(0, $delay - (time() - $lastAttempt));
            return ['retry_after' => $remaining, 'captcha_required' => $failures >= 3, 'failures' => $failures];
        } catch (Throwable) {
            return ['retry_after' => 0, 'captcha_required' => false, 'failures' => 0];
        }
    }

    public function recordAttempt(string $email, string $ipAddress, string $userAgent, bool $successful, ?int $userId = null, string $country = '', string $city = ''): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $statement = $pdo->prepare('INSERT INTO security_login_attempts (email_hash, ip_address, user_id, country, city, was_successful, created_at) VALUES (:email_hash, :ip_address, :user_id, :country, :city, :was_successful, :created_at)');
            $statement?->execute(['email_hash' => $this->emailHash($email), 'ip_address' => $ipAddress, 'user_id' => $userId, 'country' => $country, 'city' => $city, 'was_successful' => $successful ? 1 : 0, 'created_at' => date('Y-m-d H:i:s')]);
            if (!$successful || $userId === null) {
                return;
            }
            $this->recordSession($userId, $ipAddress, $userAgent, $country, $city);
            $this->recordAnomaly($userId, $ipAddress, $country);
        } catch (Throwable $exception) {
            error_log($exception->getMessage());
        }
    }

    public function sessions(int $userId): array
    {
        try {
            $statement = $this->connection->getPdo()->prepare('SELECT session_hash, ip_address, user_agent, country, city, last_seen_at, revoked_at, created_at FROM user_security_sessions WHERE user_id = :user_id ORDER BY last_seen_at DESC');
            $statement?->execute(['user_id' => $userId]);
            return $statement?->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable) {
            return [];
        }
    }

    public function revokeSession(int $userId, string $sessionHash): bool
    {
        try {
            $statement = $this->connection->getPdo()->prepare('UPDATE user_security_sessions SET revoked_at = :revoked_at WHERE user_id = :user_id AND session_hash = :session_hash AND revoked_at IS NULL');
            return $statement !== false && $statement->execute(['revoked_at' => date('Y-m-d H:i:s'), 'user_id' => $userId, 'session_hash' => $sessionHash]) && $statement->rowCount() === 1;
        } catch (Throwable) {
            return false;
        }
    }

    public function currentSessionRevoked(int $userId): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE || session_id() === '') {
            return false;
        }
        try {
            $statement = $this->connection->getPdo()->prepare('SELECT revoked_at FROM user_security_sessions WHERE user_id = :user_id AND session_hash = :session_hash LIMIT 1');
            $statement?->execute(['user_id' => $userId, 'session_hash' => hash('sha256', (string)(session_id() ?: ''))]);
            $revokedAt = $statement?->fetchColumn();
            return is_string($revokedAt) && $revokedAt !== '';
        } catch (Throwable) {
            return false;
        }
    }

    private function recordSession(int $userId, string $ipAddress, string $userAgent, string $country, string $city): void
    {
        $pdo = $this->connection->getPdo();
        $rawSession = session_status() === PHP_SESSION_ACTIVE && session_id() !== '' ? (string)session_id() : random_bytes(32);
        $sessionHash = hash('sha256', $rawSession);
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'sqlite'
            ? 'INSERT INTO user_security_sessions (user_id, session_hash, ip_address, user_agent, country, city, last_seen_at, revoked_at, created_at) VALUES (:user_id, :session_hash, :ip_address, :user_agent, :country, :city, :last_seen_at, NULL, :created_at) ON CONFLICT(session_hash) DO UPDATE SET ip_address = excluded.ip_address, user_agent = excluded.user_agent, country = excluded.country, city = excluded.city, last_seen_at = excluded.last_seen_at, revoked_at = NULL'
            : 'INSERT INTO user_security_sessions (user_id, session_hash, ip_address, user_agent, country, city, last_seen_at, revoked_at, created_at) VALUES (:user_id, :session_hash, :ip_address, :user_agent, :country, :city, :last_seen_at, NULL, :created_at) ON DUPLICATE KEY UPDATE ip_address = VALUES(ip_address), user_agent = VALUES(user_agent), country = VALUES(country), city = VALUES(city), last_seen_at = VALUES(last_seen_at), revoked_at = NULL';
        $now = date('Y-m-d H:i:s');
        $statement = $pdo->prepare($sql);
        $statement?->execute(['user_id' => $userId, 'session_hash' => $sessionHash, 'ip_address' => $ipAddress, 'user_agent' => mb_substr($userAgent, 0, 255), 'country' => $country, 'city' => $city, 'last_seen_at' => $now, 'created_at' => $now]);
        $active = $this->sessions($userId);
        foreach (array_slice(array_filter($active, static fn(array $session): bool => $session['revoked_at'] === null), $this->maxSessions) as $session) {
            $this->revokeSession($userId, (string)$session['session_hash']);
        }
    }

    private function recordAnomaly(int $userId, string $ipAddress, string $country): void
    {
        $statement = $this->connection->getPdo()->prepare('SELECT ip_address, country FROM security_login_attempts WHERE user_id = :user_id AND was_successful = 1 ORDER BY id DESC LIMIT 1 OFFSET 1');
        $statement?->execute(['user_id' => $userId]);
        $previous = $statement?->fetch(PDO::FETCH_ASSOC);
        if (!is_array($previous) || ((string)$previous['ip_address'] === $ipAddress && (string)$previous['country'] === $country)) {
            return;
        }
        $audit = $this->connection->getPdo()->prepare('INSERT INTO audit_logs (user_id, action, entity_type, entity_id, changes_json, ip_address, created_at) VALUES (:user_id, :action, :entity_type, :entity_id, :changes_json, :ip_address, :created_at)');
        $audit?->execute(['user_id' => $userId, 'action' => 'security.login_anomaly', 'entity_type' => 'User', 'entity_id' => (string)$userId, 'changes_json' => json_encode(['previous_ip' => $previous['ip_address'], 'current_ip' => $ipAddress, 'previous_country' => $previous['country'], 'current_country' => $country], JSON_THROW_ON_ERROR), 'ip_address' => $ipAddress, 'created_at' => date('Y-m-d H:i:s')]);
    }

    private function emailHash(string $email): string
    {
        return hash('sha256', mb_strtolower(trim($email)));
    }
}
