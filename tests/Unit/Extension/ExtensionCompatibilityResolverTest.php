<?php

declare(strict_types=1);

namespace Tests\Unit\Extension;

use App\Services\Extension\ExtensionCompatibilityResolver;
use PHPUnit\Framework\TestCase;

final class ExtensionCompatibilityResolverTest extends TestCase
{
    private ExtensionCompatibilityResolver $resolver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->resolver = new ExtensionCompatibilityResolver();
    }

    public function testEvaluateCompatibilitySuccess(): void
    {
        $manifest = [
            'id' => 'test-plugin',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'requires' => [
                'php' => '>=8.3',
                'framework' => '>=3.0.0',
            ],
            'dependencies' => [
                'required' => [],
                'conflicts' => [],
            ],
        ];

        $report = $this->resolver->evaluateCompatibility($manifest);
        self::assertTrue($report->isCompatible);
        self::assertEmpty($report->missingDependencies);
        self::assertEmpty($report->conflicts);
    }

    public function testMissingDependencyDetected(): void
    {
        $manifest = [
            'id' => 'child-plugin',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'dependencies' => [
                'required' => ['parent-plugin'],
            ],
        ];

        $report = $this->resolver->evaluateCompatibility($manifest, []);
        self::assertFalse($report->isCompatible);
        self::assertContains('parent-plugin', $report->missingDependencies);

        $reportWithParent = $this->resolver->evaluateCompatibility($manifest, ['parent-plugin' => true]);
        self::assertTrue($reportWithParent->isCompatible);
    }

    public function testMissingContractVersionIsRejected(): void
    {
        $report = $this->resolver->evaluateCompatibility([
            'id' => 'missing-contract',
            'requires' => [
                'php' => '>=8.3',
                'framework' => '>=3.0.0',
            ],
            'dependencies' => [
                'required' => [],
                'conflicts' => [],
            ],
        ]);

        self::assertFalse($report->isCompatible);
        self::assertSame('missing', $report->contractVersion);
    }

    public function testCapabilityDiffCalculation(): void
    {
        $old = ['capabilities' => ['routes', 'translations']];
        $new = ['capabilities' => ['routes', 'translations', 'filesystem']];

        $diff = $this->resolver->calculateCapabilityDiff($old, $new);
        self::assertSame(['filesystem'], $diff->addedCapabilities);
        self::assertEmpty($diff->removedCapabilities);
        self::assertTrue($diff->hasEscalations);
    }

    public function testTopologicalDependencyOrdering(): void
    {
        $extensions = [
            ['id' => 'plugin-c', 'dependencies' => ['required' => ['plugin-b']]],
            ['id' => 'plugin-a', 'dependencies' => ['required' => []]],
            ['id' => 'plugin-b', 'dependencies' => ['required' => ['plugin-a']]],
        ];

        $ordered = $this->resolver->resolveDependencyOrder($extensions);
        $ids = array_map(fn ($e) => $e['id'], $ordered);

        self::assertSame(['plugin-a', 'plugin-b', 'plugin-c'], $ids);
    }
}
