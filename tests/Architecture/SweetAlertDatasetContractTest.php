<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class SweetAlertDatasetContractTest extends TestCase
{
    public function testEveryConfirmationFormProvidesTheDatasetContract(): void
    {
        $root = dirname(__DIR__, 2);
        $violations = [];
        foreach ([$root . '/app', $root . '/themes'] as $directory) {
            $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($directory));
            foreach ($iterator as $file) {
                if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                    continue;
                }
                $lines = file($file->getPathname(), FILE_IGNORE_NEW_LINES) ?: [];
                foreach ($lines as $lineNumber => $line) {
                    if (!str_contains($line, '<form') || !str_contains($line, 'data-confirm=')) {
                        continue;
                    }
                    $hasHelper = str_contains($line, 'confirmation_dataset(');
                    $hasAttributes = str_contains($line, 'data-endpoint=')
                        && str_contains($line, 'data-method=')
                        && str_contains($line, 'data-csrf=');
                    if (!$hasHelper && !$hasAttributes) {
                        $violations[] = $file->getPathname() . ':' . ($lineNumber + 1);
                    }
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testConfirmationDatasetEscapesAndCompletesAttributes(): void
    {
        $attributes = confirmation_dataset('/admin/items/1?next="value"', 'delete');

        self::assertStringContainsString("data-endpoint='/admin/items/1?next=&quot;value&quot;'", $attributes);
        self::assertStringContainsString("data-method='DELETE'", $attributes);
        self::assertMatchesRegularExpression("/data-csrf='[a-f0-9]{64}'/", $attributes);
    }

    public function testAdminJavascriptConsumesDatasetAndInjectsCsrfField(): void
    {
        $javascript = (string)file_get_contents(dirname(__DIR__, 2) . '/resources/assets/js/admin.js');

        self::assertStringContainsString('form.dataset.endpoint', $javascript);
        self::assertStringContainsString('form.dataset.method', $javascript);
        self::assertStringContainsString('form.dataset.csrf', $javascript);
        self::assertStringContainsString("csrfInput.name = '_token'", $javascript);
        self::assertStringNotContainsString('window.confirm(', $javascript);
        self::assertStringNotContainsString('window.alert(', $javascript);
    }
}
