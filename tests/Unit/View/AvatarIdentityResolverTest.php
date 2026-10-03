<?php

declare(strict_types=1);

namespace Tests\Unit\View;

use App\View\AvatarIdentityResolver;
use PHPUnit\Framework\TestCase;

final class AvatarIdentityResolverTest extends TestCase
{
    public function testResolveInitialsSingleWord(): void
    {
        $this->assertSame('AD', AvatarIdentityResolver::resolveInitials('admin'));
        $this->assertSame('AL', AvatarIdentityResolver::resolveInitials('ali'));
        $this->assertSame('A', AvatarIdentityResolver::resolveInitials('a'));
    }

    public function testResolveInitialsMultipleWords(): void
    {
        $this->assertSame('JD', AvatarIdentityResolver::resolveInitials('John Doe'));
        $this->assertSame('AD', AvatarIdentityResolver::resolveInitials('Ali Veli Can Demir'));
    }

    public function testResolveInitialsTurkishCharacters(): void
    {
        $this->assertSame('İS', AvatarIdentityResolver::resolveInitials('istanbul'));
        $this->assertSame('IŞ', AvatarIdentityResolver::resolveInitials('ışık'));
        $this->assertSame('ÇÖ', AvatarIdentityResolver::resolveInitials('çağrı özkan'));
        $this->assertSame('ŞÜ', AvatarIdentityResolver::resolveInitials('şükrü'));
    }

    public function testResolveInitialsEmptyAndWhitespace(): void
    {
        $this->assertSame('U', AvatarIdentityResolver::resolveInitials(''));
        $this->assertSame('U', AvatarIdentityResolver::resolveInitials('   '));
    }

    public function testResolvePaletteIndexDeterministic(): void
    {
        $index1 = AvatarIdentityResolver::resolvePaletteIndex('syrox');
        $index2 = AvatarIdentityResolver::resolvePaletteIndex('syrox');
        $this->assertSame($index1, $index2);
        $this->assertGreaterThanOrEqual(1, $index1);
        $this->assertLessThanOrEqual(8, $index1);

        $indexUpper = AvatarIdentityResolver::resolvePaletteIndex('SYROX');
        $this->assertSame($index1, $indexUpper);
    }

    public function testResolvePaletteIndexFallbackToUserId(): void
    {
        $index = AvatarIdentityResolver::resolvePaletteIndex('', 42);
        $this->assertGreaterThanOrEqual(1, $index);
        $this->assertLessThanOrEqual(8, $index);
    }

    public function testNormalizeName(): void
    {
        $this->assertSame('İSTANBUL', AvatarIdentityResolver::normalizeName('istanbul'));
        $this->assertSame('IŞIK', AvatarIdentityResolver::normalizeName('ışık'));
        $this->assertSame('', AvatarIdentityResolver::normalizeName(''));
    }
}
