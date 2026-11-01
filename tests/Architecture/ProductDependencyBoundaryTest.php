<?php

declare(strict_types=1);

namespace Tests\Architecture;

use Framework\Adapter\Source\LocalDirectoryExtensionSource;
use Framework\Engine\ManifestValidator;
use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

final class ProductDependencyBoundaryTest extends TestCase
{
    private const FORBIDDEN_FRAMEWORK_DEPENDENCIES = [
        'App\\',
        'Plugins\\',
        'Database\\',
    ];

    public function testFrameworkLayerHasZeroProductDependencies(): void
    {
        $frameworkDir = dirname(__DIR__, 2) . '/framework/src';
        self::assertDirectoryExists($frameworkDir);

        $violations = [];
        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($frameworkDir, RecursiveDirectoryIterator::SKIP_DOTS)
        );

        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'php') {
                continue;
            }

            $content = (string)file_get_contents($file->getPathname());
            foreach (self::FORBIDDEN_FRAMEWORK_DEPENDENCIES as $forbidden) {
                $pattern = '/(?<!Framework\\\\Adapter\\\\)\b' . preg_quote($forbidden, '/') . '/';
                if (preg_match($pattern, $content) === 1) {
                    $violations[] = $file->getPathname() . ' contains forbidden dependency: ' . $forbidden;
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testAllDiscoveredExtensionsPassManifestValidation(): void
    {
        $baseDir = dirname(__DIR__, 2);
        $source = new LocalDirectoryExtensionSource([
            $baseDir . '/app/Modules',
            $baseDir . '/app/Plugins',
        ]);

        $manifests = iterator_to_array($source->discover());
        self::assertGreaterThanOrEqual(58, count($manifests));

        $providerFactory = new \Framework\Engine\NativeProviderFactory();
        $validator = new ManifestValidator($providerFactory);
        $validatedIds = [];

        foreach ($manifests as $manifest) {
            $validator->validate($manifest, $validatedIds);
            $validatedIds[] = $manifest->getId();
        }

        self::assertCount(count($manifests), $validatedIds);
    }
}
