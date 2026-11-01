<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Http\Psr7Request;
use App\Services\ProfileTabService;
use PHPUnit\Framework\TestCase;

final class ProfileTabServiceTest extends TestCase
{
    public function testNormalizeTabValidValues(): void
    {
        $this->assertSame('threads', ProfileTabService::normalizeTab('threads'));
        $this->assertSame('posts', ProfileTabService::normalizeTab('posts'));
        $this->assertSame('followers', ProfileTabService::normalizeTab('followers'));
        $this->assertSame('friends', ProfileTabService::normalizeTab('friends'));
        $this->assertSame('visitors', ProfileTabService::normalizeTab('visitors'));
        $this->assertSame('about', ProfileTabService::normalizeTab('about'));
    }

    public function testNormalizeTabInvalidOrNullFallsBackToThreads(): void
    {
        $this->assertSame('threads', ProfileTabService::normalizeTab(null));
        $this->assertSame('threads', ProfileTabService::normalizeTab(''));
        $this->assertSame('threads', ProfileTabService::normalizeTab('nonexistent_tab'));
        $this->assertSame('threads', ProfileTabService::normalizeTab('admin_tab'));
    }

    public function testIsPartialRequestWithTabPartialQueryParam(): void
    {
        $request = new Psr7Request('GET', '/u/testuser?tab=posts&tab_partial=1');
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testIsPartialRequestWithPartialQueryParam(): void
    {
        $request = new Psr7Request('GET', '/u/testuser?tab=posts&partial=1');
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testIsPartialRequestReturnsFalseOnBoostedNavigationEvenWithHxRequest(): void
    {
        $request = new Psr7Request('GET', '/u/testuser', [
            'HX-Request' => 'true',
            'HX-Boosted' => 'true',
        ]);
        $this->assertFalse(ProfileTabService::isPartialRequest($request));
    }

    public function testIsPartialRequestReturnsTrueForHxTargetProfileTab(): void
    {
        $request = new Psr7Request('GET', '/u/testuser?tab=posts', [
            'HX-Request' => 'true',
            'HX-Target' => 'profile-tab-posts',
        ]);
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testXmlHttpRequestReturnsTrueForPartialTab(): void
    {
        $request = new Psr7Request('GET', '/u/testuser?tab=posts', [
            'X-Requested-With' => 'XMLHttpRequest',
        ]);
        $this->assertTrue(ProfileTabService::isPartialRequest($request));
    }

    public function testIsPartialRequestReturnsFalseForRegularRequest(): void
    {
        $request = new Psr7Request('GET', '/u/testuser');
        $this->assertFalse(ProfileTabService::isPartialRequest($request));
    }
}
