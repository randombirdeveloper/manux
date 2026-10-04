<?php

declare(strict_types=1);

namespace Tests\Architecture;

use PHPUnit\Framework\TestCase;

final class ProductionAdapterPolicyTest extends TestCase
{
    public function testGraphQLDoesNotUsePseudoParsing(): void
    {
        $source = $this->source('extensions/official/graphql_api/src/GraphQLController.php');

        self::assertStringNotContainsString('GraphQLQueryParser', $source);
        self::assertStringNotContainsString('str_contains($query', $source);
        self::assertStringContainsString('GraphQLExecutorInterface', $source);
        self::assertStringContainsString("Config::get('graphql.enabled', false)", $source);
    }

    public function testMarketplaceAndLicensingDoNotReturnSyntheticSuccess(): void
    {
        $marketplace = $this->source('app/View/Theme/ThemeMarketplaceClient.php');
        $licensing = $this->source('app/View/Theme/ThemeLicensingEngine.php');

        self::assertStringContainsString('HttpClientInterface', $marketplace);
        self::assertStringNotContainsString('ZipArchive::CREATE', $marketplace);
        self::assertStringNotContainsString('cyberpunk-pro', $marketplace);
        self::assertStringNotContainsString('strlen($trimmedKey) <', $licensing);
        self::assertStringContainsString('$this->verifier === null', $licensing);
    }

    public function testQueueDeserializationUsesAnExplicitAllowlist(): void
    {
        $paths = [
            'app/Queue/Worker.php',
            'app/Queue/drivers/FileQueueDriver.php',
            'extensions/official/redis_infrastructure/src/RedisQueueDriver.php',
            'app/Queue/PhpJobSerializer.php',
        ];
        foreach ($paths as $path) {
            self::assertStringNotContainsString("'allowed_classes' => true", $this->source($path));
        }
        self::assertStringContainsString("'allowed_classes' => \$this->allowedJobClasses", $this->source('app/Queue/PhpJobSerializer.php'));
    }

    public function testControllersDoNotConstructFallbackServices(): void
    {
        $root = dirname(__DIR__, 2) . '/app/Http/Controllers';
        $violations = [];
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        foreach ($iterator as $file) {
            if (!$file->isFile() || strtolower($file->getExtension()) !== 'php') {
                continue;
            }
            if (preg_match('/\?\?\s+new\s+[A-Z\\\\]/', (string)file_get_contents($file->getPathname())) === 1) {
                $violations[] = $file->getPathname();
            }
        }

        self::assertSame([], $violations);
    }

    private function source(string $relativePath): string
    {
        return (string)file_get_contents(dirname(__DIR__, 2) . '/' . $relativePath);
    }
}
