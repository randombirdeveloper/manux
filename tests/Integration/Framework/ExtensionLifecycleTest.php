<?php

declare(strict_types=1);

namespace Tests\Integration\Framework;

use Framework\Adapter\State\FileExtensionStateStore;
use Framework\Contracts\Extension\ExtensionManifest;
use Framework\Contracts\Extension\ExtensionType;
use Framework\Engine\DependencyResolver;
use Framework\Engine\ManifestValidator;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class ExtensionLifecycleTest extends TestCase
{
    public function testThrowsOnMissingRequiredDependency(): void
    {
        $manifestA = new ExtensionManifest(
            'module-a',
            ExtensionType::MODULE,
            '1.0.0',
            '1.0',
            'NonExistentProvider',
            ['required' => ['module-b']]
        );

        $resolver = new DependencyResolver();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Missing required dependency: module-b required by module-a');

        $resolver->resolve(['module-a' => $manifestA], ['module-a']);
    }

    public function testThrowsOnCircularRequiredDependency(): void
    {
        $manifestA = new ExtensionManifest(
            'module-a',
            ExtensionType::MODULE,
            '1.0.0',
            '1.0',
            'NonExistentProviderA',
            ['required' => ['module-b']]
        );

        $manifestB = new ExtensionManifest(
            'module-b',
            ExtensionType::MODULE,
            '1.0.0',
            '1.0',
            'NonExistentProviderB',
            ['required' => ['module-a']]
        );

        $resolver = new DependencyResolver();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Circular dependency detected involving');

        $resolver->resolve(['module-a' => $manifestA, 'module-b' => $manifestB], ['module-a', 'module-b']);
    }

    public function testThrowsOnDuplicateExtensionId(): void
    {
        $validator = new ManifestValidator();
        $manifest1 = new ExtensionManifest('test-ext', ExtensionType::PLUGIN, '1.0.0', '1.0', 'ProviderClass1');
        $manifest2 = new ExtensionManifest('test-ext', ExtensionType::PLUGIN, '1.0.0', '1.0', 'ProviderClass2');

        $validator->validate($manifest1, []);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('Duplicate extension manifest id: test-ext');

        $validator->validate($manifest2, ['test-ext']);
    }

    public function testThrowsWhenDeactivatingExtensionWithActiveDependents(): void
    {
        $manifestA = new ExtensionManifest(
            'module-a',
            ExtensionType::MODULE,
            '1.0.0',
            '1.0',
            'ProviderA',
            ['required' => ['module-b']]
        );

        $manifestB = new ExtensionManifest(
            'module-b',
            ExtensionType::MODULE,
            '1.0.0',
            '1.0',
            'ProviderB'
        );

        $resolver = new DependencyResolver();

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('Cannot deactivate extension because active extensions depend on it: module-a');

        $resolver->assertCanDeactivate('module-b', [$manifestA, $manifestB]);
    }

    public function testStateStoreIncrementsRevisionOnToggle(): void
    {
        $store = new FileExtensionStateStore(null, ['ext-1']);
        $initialRevision = $store->getRevision();

        $newRev = $store->activate('ext-2');
        self::assertSame($initialRevision + 1, $newRev);
        self::assertTrue($store->isExtensionActive('ext-2'));

        $deactRev = $store->deactivate('ext-1');
        self::assertSame($newRev + 1, $deactRev);
        self::assertFalse($store->isExtensionActive('ext-1'));
    }
}
