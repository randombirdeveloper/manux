<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class NoFirstPartyCommentsTest extends TestCase
{
    public function testFirstPartyPhpContainsNoCommentTokens(): void
    {
        $violations = [];
        foreach ($this->phpFiles() as $file) {
            foreach (token_get_all((string)file_get_contents($file)) as $token) {
                if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    $violations[] = $file . ':' . $token[2];
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testFrontendAndShellSourcesContainNoComments(): void
    {
        $violations = [];
        foreach ($this->sourceFiles() as $file) {
            $contents = (string)file_get_contents($file);
            $extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            $pattern = match ($extension) {
                'js' => '/^\s*\/\/|\/\*|\*\//m',
                'css' => '/\/\*|\*\//',
                'html', 'php' => '/<!--|-->/',
                'sh' => '/^(?!#!)\s*#/m',
                default => '/(?!) /',
            };
            if (preg_match($pattern, $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    private function phpFiles(): array
    {
        $files = [];
        foreach (['app', 'bootstrap', 'config', 'database', 'framework', 'lang', 'routes', 'tests', 'themes'] as $root) {
            $directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../' . $root));
            foreach ($directory as $file) {
                if ($file->isFile() && $file->getExtension() === 'php') {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }

    private function sourceFiles(): array
    {
        $files = [];
        foreach (['app', 'bootstrap', 'config', 'database', 'framework', 'public', 'resources', 'routes', 'themes'] as $root) {
            $directory = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(__DIR__ . '/../../' . $root));
            foreach ($directory as $file) {
                if ($file->isFile() && in_array(strtolower($file->getExtension()), ['js', 'css', 'html', 'sh'], true)) {
                    $pathname = $file->getPathname();
                    if (str_contains($pathname, '/public/build/assets/vendor-') || str_contains($pathname, '/public/assets/vendor/')) {
                        continue;
                    }
                    $files[] = $pathname;
                }
            }
        }

        foreach (['mariadb-setup.sh', 'ROLLBACK.sh'] as $file) {
            $path = __DIR__ . '/../../' . $file;
            if (is_file($path)) {
                $files[] = $path;
            }
        }

        return $files;
    }
}
