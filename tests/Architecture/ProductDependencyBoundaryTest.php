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
                if (str_contains($content, $forbidden)) {
                    $violations[] = $file->getPathname() . ' contains forbidden dependency: ' . $forbidden;
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testFrameworkLayerHasZeroCommentTokens(): void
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

            $tokens = token_get_all((string)file_get_contents($file->getPathname()));
            foreach ($tokens as $token) {
                if (is_array($token) && in_array($token[0], [T_COMMENT, T_DOC_COMMENT], true)) {
                    $violations[] = $file->getPathname() . ':' . $token[2];
                }
            }
        }

        self::assertSame([], $violations);
    }

    public function testEveryFrameworkFileDeclaresStrictTypes(): void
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
            if (preg_match('/^<\?php\s+declare\(strict_types=1\);/', $content) !== 1) {
                $violations[] = $file->getPathname();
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
