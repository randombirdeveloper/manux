<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class NoRequireStatementTest extends TestCase
{
    private const ALLOWED_FILES = [
        'app/View/ViewRenderer.php',
        'app/Core/CliBootstrap.php',
        'app/Core/FileLoader.php',
    ];

    public function testNoDirectRequireOrIncludeInAppDirectory(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $appDir = $baseDir . '/app';
        $violations = $this->findRequireTokens($appDir, self::ALLOWED_FILES);

        self::assertSame([], $violations, 'Direct require/include calls found in app/ directory. Use FileLoader or ViewRenderer.');
    }

    public function testNoDirectRequireOrIncludeInThemesDirectory(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $themesDir = $baseDir . '/themes';
        $violations = $this->findRequireTokens($themesDir, []);

        self::assertSame([], $violations, 'Direct require/include calls found in themes/ directory. Use FileLoader::include() or FileLoader::capture().');
    }

    public function testNoDirectRequireOrIncludeInConfigDirectory(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $configDir = $baseDir . '/config';
        $violations = $this->findRequireTokens($configDir, []);

        self::assertSame([], $violations, 'Direct require/include calls found in config/ directory.');
    }

    public function testNoDirectRequireOrIncludeInRoutesDirectory(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $routesDir = $baseDir . '/routes';
        $violations = $this->findRequireTokens($routesDir, []);

        self::assertSame([], $violations, 'Direct require/include calls found in routes/ directory.');
    }

    public function testNoDirectRequireOrIncludeInTestsDirectory(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $testsDir = $baseDir . '/tests';
        $violations = $this->findRequireTokens($testsDir, ['tests/bootstrap.php', 'tests/prepare-database.php', 'tests/parallel-runner.php']);

        self::assertSame([], $violations, 'Direct require/include calls found in tests/ directory. Use FileLoader::load(), FileLoader::requireOnce(), or FileLoader::include().');
    }

    private function findRequireTokens(string $directoryPath, array $allowedRelativePaths): array
    {
        $baseDir = dirname(__DIR__, 2) . '/';
        $violations = [];

        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directoryPath));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $pathname = $file->getPathname();
            $relativePath = str_replace($baseDir, '', $pathname);

            if (in_array($relativePath, $allowedRelativePaths, true)) {
                continue;
            }

            $content = (string)file_get_contents($pathname);
            $tokens = token_get_all($content);

            $count = count($tokens);
            for ($i = 0; $i < $count; $i++) {
                $token = $tokens[$i];
                if (is_array($token)) {
                    $tokenId = $token[0];
                    $line = $token[2];

                    if (in_array($tokenId, [T_REQUIRE, T_REQUIRE_ONCE, T_INCLUDE, T_INCLUDE_ONCE], true)) {
                        $prevIndex = $i - 1;
                        while ($prevIndex >= 0 && is_array($tokens[$prevIndex]) && $tokens[$prevIndex][0] === T_WHITESPACE) {
                            $prevIndex--;
                        }

                        if ($prevIndex >= 0 && is_array($tokens[$prevIndex])) {
                            $prevTokenId = $tokens[$prevIndex][0];
                            if (in_array($prevTokenId, [T_DOUBLE_COLON, T_OBJECT_OPERATOR, T_NULLSAFE_OBJECT_OPERATOR, T_FUNCTION], true)) {
                                continue;
                            }
                        }

                        $tokenName = token_name($tokenId);
                        $violations[] = "{$relativePath}:{$line} ({$tokenName})";
                    }
                }
            }
        }

        return $violations;
    }
}
