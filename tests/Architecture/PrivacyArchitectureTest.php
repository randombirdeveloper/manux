<?php

declare(strict_types=1);

namespace Tests\Architecture;

use App\Privacy\AnonymizationService;
use App\Privacy\DataDeletionService;
use App\Privacy\DataExportService;
use App\Privacy\RetentionPolicyRunner;
use PHPUnit\Framework\TestCase;

final class PrivacyArchitectureTest extends TestCase
{
    public function testPrivacyClassesExistAndAreFinal(): void
    {
        $classes = [
            AnonymizationService::class,
            DataExportService::class,
            DataDeletionService::class,
            RetentionPolicyRunner::class,
        ];

        foreach ($classes as $class) {
            self::assertTrue(class_exists($class));
            $reflection = new \ReflectionClass($class);
            self::assertTrue($reflection->isFinal());
        }
    }

    public function testPrivacyTranslationKeysExistInAllLocales(): void
    {
        $locales = ['en', 'tr', 'de'];
        $requiredKeys = [
            'export_success',
            'export_failed',
            'purge_success',
            'user_anonymized',
            'user_deleted',
            'user_not_found',
            'cli',
        ];

        foreach ($locales as $locale) {
            $path = dirname(__DIR__, 2) . "/app/Modules/Operations/Resources/lang/{$locale}/privacy.php";
            self::assertFileExists($path);
            $translations = \App\Core\FileLoader::load($path);
            self::assertIsArray($translations);

            foreach ($requiredKeys as $key) {
                self::assertArrayHasKey($key, $translations);
            }
        }
    }
}
