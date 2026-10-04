<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Application\Contracts\ReadinessProbeInterface;
use App\Cache\Cache;
use App\Console\CommandInterface;
use App\Core\Container;
use App\Core\Path;
use App\Database\Connection;
use App\I18n\Translator;
use Psr\SimpleCache\CacheInterface;
use ReflectionClass;
use Throwable;

final class DoctorCommand implements CommandInterface
{
    public function __construct(
        private readonly ?ReadinessProbeInterface $probe = null,
        private readonly ?CacheInterface $cache = null,
        private readonly ?Translator $translator = null
    ) {
    }

    public function getName(): string
    {
        return 'doctor';
    }

    public function getDescription(): string
    {
        return $this->trans('cli.doctor_desc');
    }

    public function execute(array $args): int
    {
        $allPassed = true;

        $phpVersion = PHP_VERSION;
        $phpOk = version_compare($phpVersion, '8.3.0', '>=');
        if (!$phpOk) {
            $allPassed = false;
        }
        $this->outputCheck('cli.doctor_check_php', [
            'version' => $phpVersion,
            'status' => $this->statusText($phpOk),
        ]);

        $requiredExtensions = ['pdo', 'mbstring', 'curl', 'json', 'openssl'];
        foreach ($requiredExtensions as $ext) {
            $loaded = extension_loaded($ext);
            if (!$loaded) {
                $allPassed = false;
            }
            $this->outputCheck('cli.doctor_check_ext', [
                'name' => $ext,
                'status' => $this->statusText($loaded),
            ]);
        }

        $optionalExtensions = ['intl', 'zip', 'gd', 'imagick', 'opcache', 'pcntl'];
        foreach ($optionalExtensions as $ext) {
            $loaded = extension_loaded($ext);
            $this->outputCheck('cli.doctor_check_ext', [
                'name' => $ext,
                'status' => $this->statusText($loaded),
            ]);
        }

        $dirs = [
            Path::storage(),
            Path::storage('logs'),
            Path::storage('framework'),
            Path::storage('framework/cache'),
        ];
        foreach ($dirs as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $writable = is_dir($dir) && is_writable($dir);
            if (!$writable) {
                $allPassed = false;
            }
            $this->outputCheck('cli.doctor_check_dir', [
                'dir' => basename($dir),
                'status' => $this->statusText($writable),
            ]);
        }

        $dbOk = false;
        try {
            $probe = $this->probe ?? (Container::getInstance()->has(ReadinessProbeInterface::class)
                ? Container::getInstance()->get(ReadinessProbeInterface::class)
                : null);
            if ($probe !== null) {
                $checks = $probe->checks();
                $dbOk = !empty($checks['database']);
            } elseif (Container::getInstance()->has(Connection::class)) {
                $dbOk = Container::getInstance()->get(Connection::class)->getPdo() !== null;
            }
        } catch (Throwable) {
            $dbOk = false;
        }
        if (!$dbOk) {
            $allPassed = false;
        }
        $this->outputCheck('cli.doctor_check_db', [
            'status' => $this->statusText($dbOk),
        ]);

        $cacheOk = false;
        $driverName = 'default';
        try {
            $cache = $this->cache;
            if ($cache === null && Container::getInstance()->has(CacheInterface::class)) {
                $cache = Container::getInstance()->get(CacheInterface::class);
            }
            if ($cache === null) {
                $cache = new Cache();
            }
            $driverName = (new ReflectionClass($cache))->getShortName();
            $testKey = '__doctor_probe_' . bin2hex(random_bytes(4));
            $cache->set($testKey, 'ok', 5);
            $val = $cache->get($testKey);
            $cache->delete($testKey);
            $cacheOk = ($val === 'ok');
        } catch (Throwable) {
            $cacheOk = false;
        }
        if (!$cacheOk) {
            $allPassed = false;
        }
        $this->outputCheck('cli.doctor_check_cache', [
            'driver' => $driverName,
            'status' => $this->statusText($cacheOk),
        ]);

        if ($allPassed) {
            $prefix = $this->trans('cli.prefix_success');
            $msg = $this->trans('cli.doctor_all_passed');
            echo $this->trans('cli.output_line', ['prefix' => $prefix, 'message' => $msg]) . PHP_EOL;
            return 0;
        }

        $prefix = $this->trans('cli.prefix_error');
        $msg = $this->trans('cli.doctor_issues_found');
        echo $this->trans('cli.output_line', ['prefix' => $prefix, 'message' => $msg]) . PHP_EOL;
        return 1;
    }

    private function statusText(bool $ok): string
    {
        $key = $ok ? 'cli.doctor_pass' : 'cli.doctor_fail';
        return $this->trans($key);
    }

    private function outputCheck(string $key, array $params): void
    {
        $line = $this->trans($key, $params);
        echo $line . PHP_EOL;
    }

    private function trans(string $key, array $params = []): string
    {
        return $this->translator?->trans($key, $params) ?? __($key, $params);
    }
}
