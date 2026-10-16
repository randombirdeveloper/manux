<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use App\Adapters\Extension\ExtensionSourceFactory;
use App\Exceptions\SecurityConfigurationException;
use App\Services\Extension\ExtensionSecurityPolicy;
use PHPUnit\Framework\TestCase;

final class ExtensionSourceSecurityTest extends TestCase
{
    private string $rootDir;

    protected function setUp(): void
    {
        $this->rootDir = sys_get_temp_dir() . '/extension_source_' . bin2hex(random_bytes(6));
        $packageDir = $this->rootDir . '/plugins/unsigned_extension';
        mkdir($packageDir, 0755, true);
        file_put_contents($packageDir . '/extension.json', (string)json_encode([
            'id' => 'unsigned_extension',
            'name' => 'Unsigned Extension',
            'type' => 'plugin',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'provider' => 'Example\\UnsignedExtensionProvider',
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => [], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => ['config' => null, 'routes' => [], 'translations' => [], 'views' => [], 'assets' => []],
            'contributions' => [
                'commands' => [], 'middlewares' => [], 'listeners' => [], 'permissions' => [], 'menus' => [],
                'schedules' => [], 'slots' => [], 'healthChecks' => [], 'seo' => [], 'sitemaps' => [],
            ],
            'capabilities' => [],
        ]));
    }

    protected function tearDown(): void
    {
        $manifest = $this->rootDir . '/plugins/unsigned_extension/extension.json';
        @unlink($manifest);
        @rmdir(dirname($manifest));
        @rmdir($this->rootDir . '/plugins');
        @rmdir($this->rootDir);
    }

    public function testExternalRuntimeSourceRejectsUnsignedExtensionByDefault(): void
    {
        $sources = (new ExtensionSourceFactory(
            $this->rootDir,
            securityPolicy: new ExtensionSecurityPolicy(false)
        ))->createSources([
            'local' => ['path' => 'plugins', 'trusted' => false],
        ]);

        $this->expectException(SecurityConfigurationException::class);
        iterator_to_array($sources[0]->discover());
    }

    public function testExternalRuntimeSourceUsesSameUnsignedPolicyAsInstaller(): void
    {
        $sources = (new ExtensionSourceFactory(
            $this->rootDir,
            securityPolicy: new ExtensionSecurityPolicy(true)
        ))->createSources([
            'local' => ['path' => 'plugins', 'trusted' => false],
        ]);

        $manifests = iterator_to_array($sources[0]->discover());

        self::assertCount(1, $manifests);
        self::assertSame('unsigned_extension', $manifests[0]->getId());
    }

    public function testComposerSourceUsesSameUnsignedPolicyAsInstaller(): void
    {
        $vendorDir = $this->rootDir . '/vendor';
        $composerDir = $vendorDir . '/composer';
        $packageDir = $vendorDir . '/example/unsigned-composer-extension';
        mkdir($composerDir, 0755, true);
        mkdir($packageDir, 0755, true);
        copy($this->rootDir . '/plugins/unsigned_extension/extension.json', $packageDir . '/extension.json');
        file_put_contents($composerDir . '/installed.json', (string)json_encode([
            'packages' => [[
                'name' => 'example/unsigned-composer-extension',
                'install-path' => '../example/unsigned-composer-extension',
            ]],
        ]));

        try {
            $sources = (new ExtensionSourceFactory(
                $this->rootDir,
                securityPolicy: new ExtensionSecurityPolicy(false)
            ))->createSources([
                'composer' => ['enabled' => true, 'trusted' => false],
            ]);

            $this->expectException(SecurityConfigurationException::class);
            iterator_to_array($sources[0]->discover());
        } finally {
            @unlink($composerDir . '/installed.json');
            @unlink($packageDir . '/extension.json');
            @rmdir($packageDir);
            @rmdir($vendorDir . '/example');
            @rmdir($composerDir);
            @rmdir($vendorDir);
        }
    }
}
