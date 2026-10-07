<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class PermissionEnumUsageArchitectureTest extends TestCase
{
    public function testNoRawPermissionStringsInFirstPartyAuthorizationCalls(): void
    {
        $appDir = dirname(__DIR__, 2) . '/app';
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($appDir));

        $forbiddenPatterns = [
            '/\->allows\(\s*[^,]+,\s*[\'"][a-z0-9_]+\.[a-z0-9_]+[\'"]\s*(\)|,)/i',
            '/\->hasCapability\(\s*[^,]+,\s*[\'"][a-z0-9_]+\.[a-z0-9_]+[\'"]\s*(\)|,)/i',
            '/\->roleHasCapability\(\s*[^,]+,\s*[\'"][a-z0-9_]+\.[a-z0-9_]+[\'"]\s*(\)|,)/i',
            '/\->roleHasPermission\(\s*[^,]+,\s*[\'"](thread|post|category|member|role|system|moderation|settings|theme|language|feed|knowledge|clubs|pm)\.[a-z0-9_]+[\'"]\s*(\)|,)/i',
        ];

        $violations = [];

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $path = $file->getPathname();
            if (
                str_contains($path, 'app/Security/PermissionRegistry.php') ||
                str_contains($path, 'app/Security/PermissionSynchronizer.php') ||
                str_contains($path, 'app/Domain/Enums/SystemCapability.php') ||
                str_contains($path, 'app/Infrastructure/Authorization/EntityManagerPrincipalAuthorization.php') ||
                str_contains($path, 'app/Infrastructure/Persistence/EntityManagerPermissionRepository.php') ||
                str_contains($path, 'app/Auth/RbacEngine.php')
            ) {
                continue;
            }

            $content = file_get_contents($path);
            if ($content === false) {
                continue;
            }

            foreach ($forbiddenPatterns as $pattern) {
                if (preg_match($pattern, $content, $matches)) {
                    $violations[] = sprintf(
                        "File %s contains raw string literal in authorization call: %s",
                        str_replace(dirname(__DIR__, 2) . '/', '', $path),
                        trim($matches[0])
                    );
                }
            }
        }

        self::assertSame([], $violations, implode("\n", $violations));
    }
}
