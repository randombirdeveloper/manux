<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Settings\SettingsSchemaManager;
use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

class DefaultMaintenanceManager implements MaintenanceManagerInterface
{
    private Connection $connection;
    private SettingsSchemaManager $settings;
    private EntityManager $entityManager;

    public function __construct(
        ?Connection $connection = null,
        ?SettingsSchemaManager $settings = null,
        ?EntityManager $entityManager = null
    ) {
        $this->connection = $connection ?? (app()->has(Connection::class) ? app(Connection::class) : new Connection());
        $this->settings = $settings ?? (app()->has(SettingsSchemaManager::class) ? app(SettingsSchemaManager::class) : new SettingsSchemaManager());
        $this->entityManager = $entityManager ?? new EntityManager($this->connection);
    }

    public function isMaintenanceActive(?DateTimeImmutable $now = null): bool
    {
        return $this->getMaintenanceStatus($now) === 'active';
    }

    public function getMaintenanceStatus(?DateTimeImmutable $now = null): string
    {
        if (!filter_var($this->settings->getSetting('maintenance_mode', false), FILTER_VALIDATE_BOOLEAN)) {
            return 'off';
        }

        $now = $now ?? new DateTimeImmutable('now', new DateTimeZone('UTC'));
        $startStr = trim((string)$this->settings->getSetting('maintenance_start_at', ''));

        if ($startStr !== '') {
            try {
                $startAt = new DateTimeImmutable($startStr, new DateTimeZone('UTC'));
                if ($now < $startAt) {
                    return 'scheduled';
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return 'active';
    }

    public function getMaintenanceMessage(): string
    {
        $msg = trim((string)$this->settings->getSetting('maintenance_message', ''));
        if ($msg !== '') {
            return $msg;
        }

        $reason = trim((string)$this->settings->getSetting('maintenance_mode_reason', ''));
        if ($reason !== '' && $reason !== 'admin.modules.settings.maintenance_default_reason') {
            return $reason;
        }

        return (string)__('maintenance.default_message');
    }

    public function getMaintenanceTitle(): string
    {
        $title = trim((string)$this->settings->getSetting('maintenance_title', ''));
        return $title !== '' ? $title : (string)__('maintenance.default_heading');
    }

    public function getAllowedIps(): string
    {
        return (string)$this->settings->getSetting('maintenance_allowed_ips', '');
    }

    public function isIpAllowed(string $ip): bool
    {
        $cleanIp = trim($ip);
        if ($cleanIp === '') {
            return false;
        }

        if (str_starts_with($cleanIp, '::ffff:')) {
            $cleanIp = substr($cleanIp, 7);
        }

        $items = preg_split('/[\r\n,]+/', $this->getAllowedIps());
        if ($items === false) {
            return false;
        }

        $isLoopback = in_array($cleanIp, ['127.0.0.1', '::1', 'localhost'], true);

        foreach ($items as $item) {
            $allowed = trim($item);
            if ($allowed === '') {
                continue;
            }
            if (str_starts_with($allowed, '::ffff:')) {
                $allowed = substr($allowed, 7);
            }
            if ($allowed === $cleanIp) {
                return true;
            }
            if ($isLoopback && in_array($allowed, ['127.0.0.1', '::1', 'localhost'], true)) {
                return true;
            }
        }

        return false;
    }

    public function getMaintenanceConfig(): array
    {
        $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
        return [
            'mode' => (bool)filter_var($this->settings->getSetting('maintenance_mode', false), FILTER_VALIDATE_BOOLEAN),
            'status' => $this->getMaintenanceStatus($now),
            'title' => $this->getMaintenanceTitle(),
            'message' => $this->getMaintenanceMessage(),
            'start_at' => $this->settings->getSetting('maintenance_start_at', null),
            'estimated_end_at' => $this->settings->getSetting('maintenance_estimated_end_at', null),
            'allowed_ips' => $this->getAllowedIps(),
            'overlay_opacity' => (float)$this->settings->getSetting('maintenance_overlay_opacity', 0.82),
            'animation_speed' => (string)$this->settings->getSetting('maintenance_animation_speed', 'normal'),
            'sakura_enabled' => (bool)filter_var($this->settings->getSetting('maintenance_sakura_enabled', true), FILTER_VALIDATE_BOOLEAN),
            'posters' => $this->getPosters(),
            'server_time' => $now->format(DateTimeImmutable::ATOM),
        ];
    }

    public function updateMaintenanceConfig(array $config): void
    {
        $mapping = [
            'mode' => fn ($v) => !empty($v) ? '1' : '0',
            'title' => fn ($v) => trim((string)$v),
            'start_at' => fn ($v) => $v ? trim((string)$v) : '',
            'estimated_end_at' => fn ($v) => $v ? trim((string)$v) : '',
            'allowed_ips' => fn ($v) => trim((string)$v),
            'overlay_opacity' => fn ($v) => (string)max(0.0, min(1.0, (float)$v)),
            'animation_speed' => fn ($v) => in_array((string)$v, ['slow', 'normal', 'fast', 'off'], true) ? (string)$v : 'normal',
            'sakura_enabled' => fn ($v) => !empty($v) ? '1' : '0',
        ];

        foreach ($mapping as $key => $transformer) {
            if (array_key_exists($key, $config)) {
                $this->settings->updateSetting('maintenance_' . $key, $transformer($config[$key]));
            }
        }

        if (array_key_exists('message', $config)) {
            $msg = trim((string)$config['message']);
            $this->settings->updateSetting('maintenance_message', $msg);
            $this->settings->updateSetting('maintenance_mode_reason', $msg);
        }
    }

    public function updateMaintenance(bool $active, string $message = '', string $allowedIps = ''): void
    {
        $this->updateMaintenanceConfig(['mode' => $active, 'message' => $message, 'allowed_ips' => $allowedIps]);
    }

    public function getPosters(): array
    {
        $custom = $this->settings->getSetting('maintenance_posters', null);
        if (is_string($custom) && trim($custom) !== '') {
            $decoded = json_decode($custom, true);
            if (is_array($decoded) && !empty($decoded)) {
                return array_values($decoded);
            }
        }

        $dir = \App\Core\Path::public('assets/maintenance/posters');
        if (!is_dir($dir)) {
            return [];
        }

        $files = glob($dir . '/*.webp');
        if ($files === false || empty($files)) {
            return [];
        }

        $posters = array_map(fn ($f) => '/assets/maintenance/posters/' . basename($f), $files);
        sort($posters, SORT_NATURAL);
        return $posters;
    }

    public function uploadPoster(string $tempFilePath, string $originalName): string
    {
        if (!is_file($tempFilePath) || ($info = @getimagesize($tempFilePath)) === false) {
            throw new InvalidArgumentException((string)__('admin.modules.maintenance.invalid_image'));
        }

        $mimes = ['image/webp' => 'webp', 'image/jpeg' => 'jpg', 'image/png' => 'png'];
        $mime = (string)($info['mime'] ?? '');
        if (!isset($mimes[$mime])) {
            throw new InvalidArgumentException((string)__('admin.modules.maintenance.invalid_image'));
        }

        $destDir = \App\Core\Path::public('assets/maintenance/posters');
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $filename = 'poster_' . bin2hex(random_bytes(8)) . '.' . $mimes[$mime];
        if (!copy($tempFilePath, $destDir . '/' . $filename)) {
            throw new RuntimeException((string)__('errors.internal_error'));
        }

        $current = array_values(array_unique(array_merge($this->getPosters(), ['/assets/maintenance/posters/' . $filename])));
        $this->settings->updateSetting('maintenance_posters', json_encode($current));

        return '/assets/maintenance/posters/' . $filename;
    }

    public function deletePoster(string $filename): bool
    {
        $clean = basename($filename);
        $path = \App\Core\Path::public('assets/maintenance/posters/' . $clean);
        if (is_file($path)) {
            @unlink($path);
        }

        $filtered = array_values(array_filter($this->getPosters(), fn ($p) => basename($p) !== $clean));
        $this->settings->updateSetting('maintenance_posters', json_encode($filtered));
        return true;
    }

    public function resetPosters(): void
    {
        $this->settings->updateSetting('maintenance_posters', '');
    }

    public function clearCache(): void
    {
        $this->deleteDirFiles(\App\Core\Path::storage('cache'));
        $this->deleteDirFiles(\App\Core\Path::storage('views'));

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }
    }

    public function optimizeDatabase(): void
    {
        try {
            $this->entityManager->optimizeDatabase();
        } catch (Throwable $e) {
            error_log('[DefaultMaintenanceManager] optimizeDatabase failed: ' . $e->getMessage());
        }
    }

    public function pruneData(string $type): void
    {
        try {
            if ($type === 'audit_logs') {
                $ninetyDaysAgo = date('Y-m-d H:i:s', strtotime('-90 days'));
                $this->entityManager->tableDelete('audit_logs', ['created_at' => ['<', $ninetyDaysAgo]]);
            } elseif ($type === 'failed_jobs') {
                $this->entityManager->tableDelete('failed_jobs');
            } elseif ($type === 'tokens') {
                $this->entityManager->tableDelete('personal_access_tokens', ['expires_at' => ['<', date('Y-m-d H:i:s')]]);
            }
        } catch (Throwable $e) {
            error_log('[DefaultMaintenanceManager] pruneData failed: ' . $e->getMessage());
        }
    }

    private function deleteDirFiles(string $dir): void
    {
        if (!is_dir($dir) || ($files = glob($dir . '/*')) === false) {
            return;
        }

        foreach ($files as $file) {
            if (is_file($file) && !str_ends_with($file, '.gitkeep')) {
                try {
                    unlink($file);
                } catch (Throwable $e) {
                    error_log((string)__('errors.internal_error') . ': ' . $file . ' - ' . $e->getMessage());
                }
            }
        }
    }
}
