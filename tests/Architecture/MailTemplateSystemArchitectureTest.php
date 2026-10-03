<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class MailTemplateSystemArchitectureTest extends TestCase
{
    public function testAllMailSystemFilesHaveStrictTypesAndNoComments(): void
    {
        $root = dirname(__DIR__, 2);
        $mailDir = $root . '/app/Mail';

        self::assertDirectoryExists($mailDir);

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($mailDir));
        $phpFiles = [];

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }
            $phpFiles[] = $file->getPathname();
        }

        self::assertNotEmpty($phpFiles);

        foreach ($phpFiles as $filePath) {
            $content = (string)file_get_contents($filePath);
            $relPath = str_replace($root . '/', '', $filePath);

            self::assertStringContainsString('declare(strict_types=1);', $content, "Missing strict_types in {$relPath}");

            $tokens = token_get_all($content);
            foreach ($tokens as $token) {
                if (is_array($token)) {
                    $tokenType = $token[0];
                    $tokenText = $token[1];
                    $line = $token[2];

                    self::assertNotSame(
                        T_COMMENT,
                        $tokenType,
                        "Comment found in {$relPath}:{$line} -> {$tokenText}"
                    );
                    self::assertNotSame(
                        T_DOC_COMMENT,
                        $tokenType,
                        "Doc comment found in {$relPath}:{$line} -> {$tokenText}"
                    );
                }
            }
        }
    }

    public function testMailTemplateTranslationsParityAcrossLocales(): void
    {
        $root = dirname(__DIR__, 2);
        $trPath = $root . '/app/Modules/Operations/Resources/lang/tr/mail_templates.php';
        $enPath = $root . '/app/Modules/Operations/Resources/lang/en/mail_templates.php';
        $dePath = $root . '/app/Modules/Operations/Resources/lang/de/mail_templates.php';

        self::assertFileExists($trPath);
        self::assertFileExists($enPath);
        self::assertFileExists($dePath);

        $tr = \App\Core\FileLoader::load($trPath);
        $en = \App\Core\FileLoader::load($enPath);
        $de = \App\Core\FileLoader::load($dePath);

        self::assertIsArray($tr);
        self::assertIsArray($en);
        self::assertIsArray($de);

        $this->assertArrayKeysMatchRecursively($tr, $en, 'TR vs EN');
        $this->assertArrayKeysMatchRecursively($tr, $de, 'TR vs DE');
    }

    private function assertArrayKeysMatchRecursively(array $expected, array $actual, string $context): void
    {
        $expectedKeys = array_keys($expected);
        $actualKeys = array_keys($actual);
        sort($expectedKeys);
        sort($actualKeys);

        self::assertSame($expectedKeys, $actualKeys, "Keys mismatch in {$context}");

        foreach ($expected as $key => $value) {
            if (is_array($value)) {
                self::assertIsArray($actual[$key], "Key {$key} should be array in {$context}");
                $this->assertArrayKeysMatchRecursively($value, $actual[$key], "{$context} -> {$key}");
            }
        }
    }
}
