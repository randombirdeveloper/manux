<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class LayerDependencyAndExceptionPolicyTest extends TestCase
{
    public function testDomainHasNoOuterLayerDependency(): void
    {
        $violations = [];
        foreach ($this->phpFiles(dirname(__DIR__, 2) . '/app/Domain') as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/App\\\\(?:Database|Http|Infrastructure|Console|View)\\\\|\bPDO\b|Psr\\\\Http\\\\/', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testApplicationSourceContainsNoSilentCatch(): void
    {
        $violations = [];
        foreach ($this->phpFiles(dirname(__DIR__, 2) . '/app') as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/catch\s*\([^)]*\)\s*\{\s*\}/s', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testProductionPhpFilesDeclareAtMostOneNamedType(): void
    {
        $violations = [];
        foreach ($this->phpFiles(dirname(__DIR__, 2) . '/app') as $file) {
            $tokens = token_get_all((string)file_get_contents($file));
            $namedTypes = 0;
            foreach ($tokens as $index => $token) {
                if (!is_array($token) || !in_array($token[0], [T_CLASS, T_INTERFACE, T_TRAIT, T_ENUM], true)) {
                    continue;
                }
                $nextNamedToken = null;
                for ($cursor = $index + 1, $total = count($tokens); $cursor < $total; $cursor++) {
                    $candidate = $tokens[$cursor];
                    if (is_array($candidate) && in_array($candidate[0], [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT], true)) {
                        continue;
                    }
                    $nextNamedToken = $candidate;
                    break;
                }
                if (is_array($nextNamedToken) && $nextNamedToken[0] === T_STRING) {
                    $namedTypes++;
                }
            }
            if ($namedTypes > 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    private function phpFiles(string $root): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($iterator as $file) {
            if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
                $files[] = $file->getPathname();
            }
        }
        return $files;
    }
}
