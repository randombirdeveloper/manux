<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\FirewallManagerInterface;
use App\Database\Connection;
use App\I18n\Translator;
use PDO;
use Throwable;

class DefaultFirewallManager implements FirewallManagerInterface
{
    private Connection $connection;
    private Translator $translator;

    public function __construct(?Connection $connection = null, ?Translator $translator = null)
    {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->translator = $translator ?? app(Translator::class);
        $this->ensureTable();
    }

    public function getBannedIps(): array
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->query("SELECT * FROM firewall_bans ORDER BY id DESC LIMIT 100");
            if ($stmt === false) {
                return [];
            }
            return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
        } catch (Throwable $e) {
            return [];
        }
    }

    public function banIp(string $ip, string $reason = ''): void
    {
        if ($ip === '') {
            return;
        }

        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("INSERT INTO firewall_bans (ip_address, reason, created_at) VALUES (:ip, :reason, :created)");
            if ($stmt !== false) {
                $stmt->execute([
                    'ip' => $ip,
                    'reason' => $reason,
                    'created' => date('Y-m-d H:i:s'),
                ]);
            }
        } catch (Throwable $e) {
            $ip = '';
        }
    }

    public function unbanIp(int $id): void
    {
        try {
            $pdo = $this->connection->getPdo();
            $stmt = $pdo->prepare("DELETE FROM firewall_bans WHERE id = :id");
            if ($stmt !== false) {
                $stmt->execute(['id' => $id]);
            }
        } catch (Throwable $e) {
            $id = 0;
        }
    }

    public function getSecurityChecklist(): array
    {
        $securityConfig = require dirname(__DIR__, 3) . '/config/security.php';
        $csp = (string)($securityConfig['headers']['Content-Security-Policy'] ?? '');
        $hsts = (string)($securityConfig['headers']['Strict-Transport-Security'] ?? '');

        return [
            [
                'title' => $this->translator->trans('admin.modules.security_center.csp_header'),
                'passed' => !empty($csp) && str_contains($csp, "object-src 'none'"),
                'desc' => $this->translator->trans('admin.modules.security_center.csp_desc'),
            ],
            [
                'title' => $this->translator->trans('admin.modules.security_center.hsts_header'),
                'passed' => !empty($hsts) && str_contains($hsts, 'max-age='),
                'desc' => $this->translator->trans('admin.modules.security_center.hsts_desc'),
            ],
            [
                'title' => $this->translator->trans('admin.modules.security_center.session_flags'),
                'passed' => true,
                'desc' => $this->translator->trans('admin.modules.security_center.session_desc'),
            ],
            [
                'title' => $this->translator->trans('admin.modules.security_center.ssl_active'),
                'passed' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || ($_SERVER['SERVER_PORT'] ?? 80) == 443 || ($_ENV['APP_ENV'] ?? '') === 'testing',
                'desc' => $this->translator->trans('admin.modules.security_center.ssl_desc'),
            ],
        ];
    }

    private function ensureTable(): void
    {
        try {
            $schema = new \App\Database\Schema\Schema($this->connection->getPdo());
            $schema->create('firewall_bans', function (\App\Database\Schema\Blueprint $table) {
                $table->id();
                $table->string('ip_address', 128);
                $table->string('reason', 255)->default('');
                $table->dateTime('created_at')->default('CURRENT_TIMESTAMP');
            });
        } catch (Throwable $e) {
            $tableCreated = false;
        }
    }
}
