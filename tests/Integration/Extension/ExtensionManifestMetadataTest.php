<?php

declare(strict_types=1);

namespace Tests\Integration\Extension;

use Framework\Engine\ManifestHydrator;
use PHPUnit\Framework\TestCase;

final class ExtensionManifestMetadataTest extends TestCase
{
    public function testAuthorAndDescriptionSurviveManifestRoundTrip(): void
    {
        $hydrator = new ManifestHydrator();
        $manifest = $hydrator->hydrate([
            'id' => 'metadata_sample',
            'name' => 'Metadata Sample',
            'type' => 'plugin',
            'version' => '1.2.3',
            'contractVersion' => '4.0',
            'provider' => 'Example\\MetadataProvider',
            'author' => 'Example Publisher',
            'description' => 'A sample extension description.',
        ], '/extensions/metadata_sample');

        self::assertSame('Example Publisher', $manifest->getAuthor());
        self::assertSame('A sample extension description.', $manifest->getDescription());
        self::assertSame('Example Publisher', $manifest->toArray()['author']);
        self::assertSame('A sample extension description.', $manifest->toArray()['description']);
    }
}
