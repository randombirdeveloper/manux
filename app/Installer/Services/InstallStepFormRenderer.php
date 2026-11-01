<?php

declare(strict_types=1);

namespace App\Installer\Services;

use App\Core\FileLoader;
use App\Domain\Enums\DatabaseDriver;

final class InstallStepFormRenderer
{
    public function renderStep1(array $requirements): string
    {
        return FileLoader::capture('theme.default.installer.steps', [
            'step' => 1,
            'phpOk' => !empty($requirements['php']['ok']),
            'phpVer' => sanitize((string)($requirements['php']['current'] ?? '')),
            'reqVer' => sanitize((string)($requirements['php']['required'] ?? '')),
            'extensions' => (array)($requirements['extensions'] ?? []),
            'directories' => (array)($requirements['directories'] ?? []),
            'passed' => !empty($requirements['passed']),
            'nextLabel' => sanitize(__('installer.btn_next')),
        ]);
    }

    public function renderStep2(): string
    {
        $db = (array)($_SESSION['installer_db'] ?? []);

        return FileLoader::capture('theme.default.installer.steps', [
            'step' => 2,
            'driver' => sanitize((string)($db['driver'] ?? DatabaseDriver::MARIADB->value)),
            'host' => sanitize((string)($db['host'] ?? '127.0.0.1')),
            'port' => (int)($db['port'] ?? 3306),
            'database' => sanitize((string)($db['database'] ?? '')),
            'username' => sanitize((string)($db['username'] ?? '')),
            'nextLabel' => sanitize(__('installer.btn_next')),
        ]);
    }

    public function renderStep3(): string
    {
        $site = (array)($_SESSION['installer_site'] ?? []);

        return FileLoader::capture('theme.default.installer.steps', [
            'step' => 3,
            'siteName' => sanitize((string)($site['site_name'] ?? 'Manux')),
            'siteUrl' => sanitize((string)($site['site_url'] ?? 'http://127.0.0.1:8000')),
            'adminUser' => sanitize((string)($site['admin_username'] ?? 'admin')),
            'adminEmail' => sanitize((string)($site['admin_email'] ?? 'admin@forum.local')),
            'nextLabel' => sanitize(__('installer.btn_next')),
        ]);
    }

    public function renderStep4(): string
    {
        $db = (array)($_SESSION['installer_db'] ?? []);
        $site = (array)($_SESSION['installer_site'] ?? []);
        $driverEnum = DatabaseDriver::tryFromValue((string)($db['driver'] ?? DatabaseDriver::MARIADB->value)) ?? DatabaseDriver::MARIADB;

        return FileLoader::capture('theme.default.installer.steps', [
            'step' => 4,
            'dbDriver' => sanitize($driverEnum->value),
            'dbName' => sanitize($driverEnum->displayDatabase((string)($db['database'] ?? ''))),
            'dbHost' => sanitize($driverEnum->displayHost((string)($db['host'] ?? '127.0.0.1'))),
            'siteName' => sanitize((string)($site['site_name'] ?? 'Manux')),
            'adminUser' => sanitize((string)($site['admin_username'] ?? 'admin')),
            'adminEmail' => sanitize((string)($site['admin_email'] ?? '')),
            'startLabel' => sanitize(__('installer.btn_install_now')),
        ]);
    }

    public function renderStep5(string $baseDir): string
    {
        return FileLoader::capture('theme.default.installer.steps', [
            'step' => 5,
            'successTitle' => sanitize(__('installer.installed_success')),
            'successDesc' => sanitize(__('installer.installed_success_desc')),
            'cronInstruction' => sanitize(__('installer.web_cron_instruction')),
            'goAdmin' => sanitize(__('installer.btn_go_to_admin')),
            'goHome' => sanitize(__('installer.btn_go_to_home')),
            'migrateLabel' => sanitize(__('installer.btn_migrate_community')),
            'migrationUrl' => route('admin.migration.wizard'),
            'adminUrl' => route('admin.login.post'),
            'homeUrl' => route('home'),
            'cronCmd' => "* * * * * cd {$baseDir} && php bin/console hosting:cron >> /dev/null 2>&1",
        ]);
    }
}
