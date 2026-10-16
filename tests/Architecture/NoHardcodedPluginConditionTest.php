<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class NoHardcodedPluginConditionTest extends TestCase
{
    private const FORBIDDEN_PATTERNS = [
        'isPluginAttached',
        'isPluginActive',
        '::isAttached',
    ];

    public function testThemesContainNoPluginConditionalChecks(): void
    {
        $themeDir = dirname(__DIR__, 2) . '/themes';
        $violations = $this->scanDirectoryForForbiddenPatterns($themeDir);

        self::assertEmpty(
            $violations,
            "Templates must not contain hardcoded plugin checks. Use slots or hooks instead. Violations found:\n" . implode("\n", $violations)
        );
    }

    public function testApplicationServicesContainNoPluginConditionalChecks(): void
    {
        $appDir = dirname(__DIR__, 2) . '/app/Application';
        $violations = $this->scanDirectoryForForbiddenPatterns($appDir);

        self::assertEmpty(
            $violations,
            "Application services must be plugin-agnostic and use extension points instead. Violations found:\n" . implode("\n", $violations)
        );
    }

    public function testInfrastructureServicesContainNoPluginConditionalChecks(): void
    {
        $infraDir = dirname(__DIR__, 2) . '/app/Infrastructure';
        $violations = $this->scanDirectoryForForbiddenPatterns($infraDir);

        self::assertEmpty(
            $violations,
            "Infrastructure services must not hardcode plugin checks. Violations found:\n" . implode("\n", $violations)
        );
    }

    public function testControllersContainNoPluginConditionalChecks(): void
    {
        $controllerDir = dirname(__DIR__, 2) . '/app/Http/Controllers';
        $violations = $this->scanDirectoryForForbiddenPatterns($controllerDir);

        self::assertEmpty(
            $violations,
            "Controllers must not hardcode plugin checks. Violations found:\n" . implode("\n", $violations)
        );
    }

    private function scanDirectoryForForbiddenPatterns(string $directory): array
    {
        if (!is_dir($directory)) {
            return [];
        }

        $violations = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($directory, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || !in_array($file->getExtension(), ['php', 'twig'], true)) {
                continue;
            }

            $content = file_get_contents($file->getPathname());
            if ($content === false) {
                continue;
            }

            foreach (self::FORBIDDEN_PATTERNS as $pattern) {
                if (str_contains($content, $pattern)) {
                    $violations[] = $file->getPathname() . ' contains forbidden pattern: ' . $pattern;
                }
            }
        }

        return $violations;
    }
}
