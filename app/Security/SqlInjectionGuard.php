<?php

declare(strict_types=1);

namespace App\Security;

use InvalidArgumentException;

class SqlInjectionGuard
{
    /**
     * Inspect a string payload or criteria array for SQL injection attack patterns.
     * Throws InvalidArgumentException if a malicious SQL pattern is detected.
     */
    public static function inspect(mixed $input): void
    {
        if (is_array($input)) {
            foreach ($input as $key => $value) {
                self::inspect($key);
                self::inspect($value);
            }
            return;
        }

        if (!is_string($input) || $input === '') {
            return;
        }

        // 1. Comment Evasion Attacks
        if (preg_match('/(--|\/\*|\*\/|#\s*$)/i', $input)) {
            throw new InvalidArgumentException("SQL Injection pattern detected (comment evasion): {$input}");
        }

        // 2. UNION Based Injections
        if (preg_match('/\bUNION\s+(?:ALL\s+)?SELECT\b/i', $input)) {
            throw new InvalidArgumentException("SQL Injection pattern detected (UNION SELECT): {$input}");
        }

        // 3. Stacked Queries & Statement Injection
        if (preg_match('/;\s*(?:DROP|DELETE|UPDATE|INSERT|ALTER|TRUNCATE|EXEC|EXECUTE)\b/i', $input)) {
            throw new InvalidArgumentException("SQL Injection pattern detected (stacked query): {$input}");
        }

        // 4. Boolean & Time-based Blind Injections
        if (preg_match('/\b(?:OR|AND)\s+[\'"]?\d+[\'"]?\s*=\s*[\'"]?\d+[\'"]?/i', $input) ||
            preg_match('/\b(?:SLEEP|BENCHMARK|WAITFOR\s+DELAY)\s*\(/i', $input)) {
            throw new InvalidArgumentException("SQL Injection pattern detected (blind/time-based): {$input}");
        }

        // 5. Hexadecimal & CHAR encoding evasion
        if (preg_match('/0x[0-9a-fA-F]{4,}/i', $input) || preg_match('/\bCHAR\s*\(\s*\d+/i', $input)) {
            throw new InvalidArgumentException("SQL Injection pattern detected (hex/char encoding): {$input}");
        }
    }

    /**
     * Clean dynamic table/column name by allowing only standard identifier characters.
     */
    public static function escapeIdentifier(string $identifier): string
    {
        return preg_replace('/[^a-zA-Z0-9_]/', '', $identifier);
    }
}
