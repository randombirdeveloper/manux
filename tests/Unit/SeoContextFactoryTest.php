<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Seo\SeoContextFactory;
use PHPUnit\Framework\TestCase;

final class SeoContextFactoryTest extends TestCase
{
    public function testFactoryCreatesValidContextAndResolvesMetadata(): void
    {
        $factory = new SeoContextFactory(null, 'tr', 'https://forum.example.com');
        $context = $factory->createContext('forum.index', null, [], 1, 'tr');

        self::assertSame('forum.index', $context->routeName);
        self::assertSame('tr', $context->locale);
        self::assertTrue($context->isFirstPage());
        self::assertFalse($context->isPaginated());

        $metadata = $factory->createAndResolve('forum.index', null, [], 1, 'tr');
        self::assertTrue($metadata->isIndexable());
        self::assertNotNull($metadata->canonicalUrl);
        self::assertIsArray($metadata->hreflangLinks);
    }
}
