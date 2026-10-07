<?php

declare(strict_types=1);

namespace App\Http\Security;

final class CspStyleRegistry
{
    private static array $knownHashes = [
        'sha256-47DEQpj8HBSa+/TImW+5JCeuQeRkm5NMpJWZG3hSuFU=',
        'sha256-4Hp34kejS2ebnG2znG00qXJODVa0mXDBGtDnbB1o+dk=',
    ];

    public static function register(string $hash): void
    {
        $normalized = trim($hash, "' ");
        if (!in_array($normalized, self::$knownHashes, true)) {
            self::$knownHashes[] = $normalized;
        }
    }

    public static function all(): array
    {
        return self::$knownHashes;
    }

    public static function toCspString(): string
    {
        return implode(' ', array_map(static fn (string $h): string => "'{$h}'", self::$knownHashes));
    }
}
