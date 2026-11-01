<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class MailTemplateSystemArchitectureTest extends TestCase
{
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
