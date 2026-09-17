<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class CoreIsolationBoundaryTest extends TestCase
{
    private const FORBIDDEN_PLUGIN_NAMESPACE = 'App\\Plugins\\';
    private const FORBIDDEN_MODULE_NAMESPACE = 'App\\Modules\\';
    private const FORBIDDEN_DOMAIN_NAMESPACE = 'App\\Domain\\';

    private const CORE_DIRECTORIES = [
        'app/Core',
        'app/Auth',
        'app/Database',
        'app/Events',
        'framework/src',
    ];

    private const MODULE_INTERFACE_ALLOWLIST = [
        'app/Auth/EmailVerificationManager.php' => ['App\\Modules\\IdentityAccess\\Domain\\Repository\\'],
        'app/Auth/PasswordResetManager.php' => ['App\\Modules\\IdentityAccess\\Domain\\Repository\\'],
        'app/Auth/RbacEngine.php' => ['App\\Modules\\IdentityAccess\\Domain\\Repository\\'],
        'app/Auth/GuestIdentityService.php' => ['App\\Modules\\IdentityAccess\\Domain\\Repository\\'],
        'app/Database/Repositories/DatabaseEmailVerificationTokenRepository.php' => ['App\\Modules\\IdentityAccess\\Domain\\Repository\\'],
        'app/Database/Repositories/DatabaseRememberLoginTokenRepository.php' => ['App\\Modules\\IdentityAccess\\Domain\\Repository\\'],
        'app/Events/Subscribers/ReputationSubscriber.php' => ['App\\Modules\\Forum\\Domain\\Event\\'],
        'app/Events/Subscribers/SearchIndexSubscriber.php' => ['App\\Modules\\Forum\\Domain\\Event\\'],
        'app/Events/ThreadCreatedEvent.php' => ['App\\Modules\\Forum\\Domain\\Event\\'],
    ];

    public function testCoreDirectoriesContainNoPluginDependencies(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = [];

        foreach (self::CORE_DIRECTORIES as $dir) {
            $fullPath = $root . '/' . $dir;
            $dirViolations = $this->scanDirectoryForNamespace($fullPath, self::FORBIDDEN_PLUGIN_NAMESPACE);

            foreach ($dirViolations as $filePath => $refs) {
                $relative = $this->relativePath($root, $filePath);
                $violations[$relative] = $refs;
            }
        }

        self::assertEmpty(
            $violations,
            "Core directories must not import App\\Plugins\\*. Violations:\n"
            . $this->formatViolations($violations)
        );
    }

    public function testCoreDirectoriesContainNoConcreteModuleDependencies(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = [];

        foreach (self::CORE_DIRECTORIES as $dir) {
            $fullPath = $root . '/' . $dir;
            $dirViolations = $this->scanDirectoryForNamespace($fullPath, self::FORBIDDEN_MODULE_NAMESPACE);

            foreach ($dirViolations as $filePath => $refs) {
                $relative = $this->relativePath($root, $filePath);
                if (isset(self::MODULE_INTERFACE_ALLOWLIST[$relative])) {
                    $allowed = self::MODULE_INTERFACE_ALLOWLIST[$relative];
                    $filteredRefs = array_filter($refs, function (string $ref) use ($allowed) {
                        foreach ($allowed as $prefix) {
                            if (str_starts_with($ref, $prefix)) {
                                return false;
                            }
                        }
                        return true;
                    });
                    if (!empty($filteredRefs)) {
                        $violations[$relative] = $filteredRefs;
                    }
                } else {
                    $violations[$relative] = $refs;
                }
            }
        }

        self::assertEmpty(
            $violations,
            "Core directories must not import concrete App\\Modules\\* classes (interfaces allowlisted). Violations:\n"
            . $this->formatViolations($violations)
            . "\n\nModule interface allowlist entries remaining: " . count(self::MODULE_INTERFACE_ALLOWLIST)
        );
    }

    public function testAppCoreContainsNoDomainDependencies(): void
    {
        $coreDir = dirname(__DIR__, 2) . '/app/Core';
        $violations = $this->scanDirectoryForNamespace($coreDir, self::FORBIDDEN_DOMAIN_NAMESPACE);

        self::assertEmpty(
            $violations,
            "app/Core must not import App\\Domain\\*. Violations:\n" . $this->formatViolations($violations)
        );
    }

    public function testBootstrapAppContainsNoModuleOrPluginDependencies(): void
    {
        $bootstrapFile = dirname(__DIR__, 2) . '/bootstrap/app.php';
        self::assertFileExists($bootstrapFile);

        $content = (string)file_get_contents($bootstrapFile);
        $violations = [];

        foreach ([self::FORBIDDEN_MODULE_NAMESPACE, self::FORBIDDEN_PLUGIN_NAMESPACE] as $forbidden) {
            if (str_contains($content, $forbidden)) {
                $violations[] = "bootstrap/app.php contains forbidden reference to: {$forbidden}";
            }
        }

        self::assertEmpty(
            $violations,
            "bootstrap/app.php must not contain hardcoded references to Modules or Plugins. Violations:\n" . implode("\n", $violations)
        );
    }

    private function scanDirectoryForNamespace(string $directory, string $namespace): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $violations = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            $lines = explode("\n", $content);
            $refs = [];

            foreach ($lines as $line) {
                if (preg_match('/use\s+(' . preg_quote($namespace, '/') . '[^;]+)/', $line, $matches)) {
                    $refs[] = trim($matches[1]);
                }
            }

            if (!empty($refs)) {
                $violations[$file->getPathname()] = $refs;
            }
        }

        return $violations;
    }

    private function relativePath(string $root, string $fullPath): string
    {
        $normalized = str_replace('\\', '/', $fullPath);
        $normalizedRoot = str_replace('\\', '/', $root);
        return ltrim(str_replace($normalizedRoot, '', $normalized), '/');
    }

    private function formatViolations(array $violations): string
    {
        $lines = [];
        foreach ($violations as $file => $refs) {
            foreach ($refs as $ref) {
                $lines[] = "  {$file} → {$ref}";
            }
        }
        return implode("\n", $lines);
    }
}
