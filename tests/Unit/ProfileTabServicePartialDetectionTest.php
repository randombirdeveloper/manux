<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Psr7Request;
use App\Services\ProfileTabService;
use PHPUnit\Framework\TestCase;

final class ProfileTabServicePartialDetectionTest extends TestCase
{
    public function testExplicitTabPartialQueryParameterTakesPrecedence(): void
    {
        $request = new Psr7Request('GET', '/u/syrox?tab=posts&tab_partial=1');
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testLegacyPartialQueryParameterWorks(): void
    {
        $request = new Psr7Request('GET', '/u/syrox?tab=about&partial=1');
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testBoostedNavigationWithHxRequestReturnsFalse(): void
    {
        $request = new Psr7Request('GET', '/u/syrox', [
            'HX-Request' => 'true',
            'HX-Boosted' => 'true',
            'HX-Target' => 'main-content',
        ]);
        $this->assertFalse(ProfileTabService::isPartialRequest($request));
    }

    public function testUnboostedHxRequestReturnsTrueForPartialTab(): void
    {
        $request = new Psr7Request('GET', '/u/syrox?tab=posts', [
            'HX-Request' => 'true',
        ]);
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testXmlHttpRequestReturnsTrueForPartialTab(): void
    {
        $request = new Psr7Request('GET', '/u/syrox?tab=posts', [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testStandardHttpRequestReturnsFalse(): void
    {
        $request = new Psr7Request('GET', '/u/syrox');
        $this->assertFalse(ProfileTabService::isPartialRequest($request));
    }
}
