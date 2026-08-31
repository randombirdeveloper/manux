<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class FrontendBehaviorPolicyTest extends TestCase
{
    public function testTemplatesContainNoInlineStylesOrEventHandlers(): void
    {
        $violations = [];
        foreach ($this->files(['themes'], ['php', 'html']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/<style\b|\sstyle\s*=|\son(?:click|change|submit|input|load|error)\s*=/i', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testJavaScriptContainsNoNativeDialogs(): void
    {
        $violations = [];
        foreach ($this->files(['public', 'themes'], ['js']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/\b(?:alert|confirm|prompt)\s*\(/', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    public function testExecutableTemplateScriptsUseExternalSources(): void
    {
        $violations = [];
        foreach ($this->files(['themes'], ['php', 'html']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/<script(?![^>]*\bsrc=)(?![^>]*type=["\']application\/ld\+json["\'])[^>]*>/i', $contents) === 1) {
                $violations[] = $file;
            }
        }

        self::assertSame([], $violations);
    }

    private function files(array $roots, array $extensions): array
    {
        $files = [];
        foreach ($roots as $root) {
            $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname(__DIR__, 2) . '/' . $root));
            foreach ($iterator as $file) {
                if ($file->isFile() && in_array(strtolower($file->getExtension()), $extensions, true)) {
                    $files[] = $file->getPathname();
                }
            }
        }

        return $files;
    }
}
