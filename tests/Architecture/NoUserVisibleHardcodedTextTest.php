<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class NoUserVisibleHardcodedTextTest extends TestCase
{
    private array $allowlist;

    protected function setUp(): void
    {
        $this->allowlist = require dirname(__DIR__) . '/Fixtures/hardcoded_text_allowlist.php';
    }

    public function testTemplatesContainNoLiteralVisibleTextOrAccessibilityLabels(): void
    {
        $violations = [];
        $templateFiles = array_merge(
            $this->files(dirname(__DIR__, 2) . '/themes', ['php', 'html']),
            array_filter($this->files(dirname(__DIR__, 2) . '/app', ['php']), static fn(string $f): bool => str_contains($f, '/Resources/views/'))
        );
        foreach ($templateFiles as $file) {
            $contents = (string)file_get_contents($file);
            $static = (string)preg_replace('/<\?(?:php|=)?[\s\S]*?\?>/', '', $contents);

            preg_match_all('/>\s*([^<]*[A-Za-zÀ-ÿ][^<]*)\s*</u', $static, $textMatches);
            foreach ($textMatches[1] as $candidate) {
                $normalized = trim(html_entity_decode((string)$candidate, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if ($normalized !== '' && preg_match('/[A-Za-zÀ-ÿ]/u', $normalized) === 1 && !in_array($normalized, $this->allowlist['template_text'], true)) {
                    $violations[] = $file . ':text:' . $normalized;
                }
            }

            preg_match_all('/\b(?:placeholder|title|aria-label|alt)\s*=\s*(["\'])(.*?)\1/isu', $static, $attributeMatches);
            foreach ($attributeMatches[2] as $candidate) {
                $normalized = trim(html_entity_decode((string)$candidate, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                if (preg_match('/[A-Za-zÀ-ÿ]/u', $normalized) === 1 && !in_array($normalized, $this->allowlist['template_attribute'], true)) {
                    $violations[] = $file . ':attribute:' . $normalized;
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testLogsAndCliOutputDoNotStartWithLiteralProse(): void
    {
        $violations = [];
        foreach ($this->files(dirname(__DIR__, 2) . '/app', ['php']) as $file) {
            $contents = (string)file_get_contents($file);
            if (preg_match('/(?:error_log|->(?:debug|info|notice|warning|error|critical|alert|emergency))\s*\(\s*(["\'])[A-Za-zÀ-ÿ]/u', $contents) === 1) {
                $violations[] = $file . ':log';
            }
            if (preg_match('/\becho\s+(["\'])(?=[^\r\n]*[A-Za-zÀ-ÿ])(?=[^\r\n]*\1)/u', $contents) === 1) {
                $literalEchoes = [];
                preg_match_all('/\becho\s+(["\'])(.*?)\1\s*[.;]/u', $contents, $literalEchoes);
                foreach ($literalEchoes[2] as $literal) {
                    $visibleLiteral = trim(strip_tags((string)preg_replace('/\\\\[nrt]/', '', $literal)));
                    if (preg_match('/[A-Za-zÀ-ÿ]/u', $visibleLiteral) === 1 && !str_contains($literal, '$')) {
                        $violations[] = $file . ':echo:' . $literal;
                    }
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testFormLabelsAndPlaceholdersUseTranslations(): void
    {
        $violations = [];
        foreach ($this->files(dirname(__DIR__, 2) . '/app', ['php']) as $file) {
            if (str_contains($file, '/Resources/lang/') || str_contains($file, '/Resources/views/')) {
                continue;
            }
            $contents = (string)file_get_contents($file);
            preg_match_all('/["\'](?:label|placeholder)["\']\s*=>\s*(["\'])(.*?)\1/u', $contents, $matches);
            foreach ($matches[2] as $literal) {
                if ($literal === '' || in_array($literal, $this->allowlist['form_literal'], true) || preg_match('/^[a-z0-9_]+(?:\.[a-z0-9_]+)+$/', $literal) === 1) {
                    continue;
                }
                $violations[] = $file . ':' . $literal;
            }
        }

        self::assertSame([], $violations);
    }

    private function files(string $root, array $extensions): array
    {
        $files = [];
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
        foreach ($iterator as $file) {
            if ($file->isFile() && in_array(strtolower($file->getExtension()), $extensions, true)) {
                $files[] = $file->getPathname();
            }
        }
        return $files;
    }
}
