<?php

declare(strict_types=1);

namespace App\Security;

final class ShellGuard
{
    private const array DANGEROUS_FUNCTIONS = [
        'exec',
        'shell_exec',
        'system',
        'passthru',
        'proc_open',
        'popen',
        'pcntl_exec',
    ];

    public static function isFunctionAvailable(string $functionName): bool
    {
        $normalized = strtolower(trim($functionName));
        if ($normalized === '' || !function_exists($normalized)) {
            return false;
        }

        $disabledList = self::getDisabledFunctions();
        return !in_array($normalized, $disabledList, true);
    }

    public static function isShellExecutionAllowed(): bool
    {
        $allowEnv = $_ENV['ALLOW_SHELL_EXEC'] ?? getenv('ALLOW_SHELL_EXEC') ?: 'false';
        if (!filter_var($allowEnv, FILTER_VALIDATE_BOOL)) {
            return false;
        }

        return self::isFunctionAvailable('exec');
    }

    public static function getDisabledFunctions(): array
    {
        $raw = (string)ini_get('disable_functions') . ',' . (string)ini_get('suhosin.executor.func.blacklist');
        if (trim($raw, ',') === '') {
            return [];
        }

        $items = array_map(
            static fn (string $fn): string => strtolower(trim($fn)),
            explode(',', $raw)
        );

        return array_values(array_filter($items, static fn (string $fn): bool => $fn !== ''));
    }

    public static function auditEnvironment(): array
    {
        $status = [];
        foreach (self::DANGEROUS_FUNCTIONS as $fn) {
            $status[$fn] = self::isFunctionAvailable($fn);
        }

        return [
            'shell_execution_allowed' => self::isShellExecutionAllowed(),
            'functions_available' => $status,
            'curl_available' => self::isFunctionAvailable('curl_init') && self::isFunctionAvailable('curl_exec'),
            'streams_available' => in_array('https', stream_get_wrappers(), true) || in_array('http', stream_get_wrappers(), true),
        ];
    }
}
