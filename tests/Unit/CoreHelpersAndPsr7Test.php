<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Http\Psr7Uri;
use App\Exceptions\PersistenceException;
use App\Exceptions\RateLimitExceededException;

class CoreHelpersAndPsr7Test extends TestCase
{
    public function testAppHelper(): void
    {
        $container = app();
        $this->assertInstanceOf(Container::class, $container);

        $resolved = app(Container::class);
        $this->assertInstanceOf(Container::class, $resolved);
    }

    public function testTranslationHelpers(): void
    {
        $translated = __('app.name');
        $this->assertNotEmpty($translated);

        $transAlt = trans('app.name');
        $this->assertEquals($translated, $transAlt);

        $choice = trans_choice('notifications.unread', 5, ['count' => 5]);
        $this->assertNotEmpty($choice);
    }

    public function testUrlAndAssetHelpers(): void
    {
        $siteUrl = site_url('forum/threads');
        $this->assertStringContainsString('forum/threads', $siteUrl);

        $urlAlt = url('forum/threads');
        $this->assertEquals($siteUrl, $urlAlt);

        $assetUrl = asset('css/app.css');
        $this->assertStringContainsString('assets/css/app.css', $assetUrl);

        $themeAssetUrl = theme_asset('css/theme.css', 'dark');
        $this->assertStringContainsString('themes/dark/assets/css/theme.css', $themeAssetUrl);

        $prefix = admin_prefix();
        $this->assertNotEmpty($prefix);

        $adminUrl = admin_url('settings');
        $this->assertStringContainsString('settings', $adminUrl);

        $routeUrl = route('dashboard');
        $this->assertNotEmpty($routeUrl);
    }

    public function testPsr7UriMethods(): void
    {
        $urlStr = 'https://user:pass@forum.example.com:8080/threads/view?id=5#post-12';
        $uri = new Psr7Uri($urlStr);

        $this->assertEquals('https', $uri->getScheme());
        $this->assertEquals('forum.example.com', $uri->getAuthority());
        $this->assertEquals('forum.example.com', $uri->getHost());
        $this->assertEquals(8080, $uri->getPort());
        $this->assertEquals('/threads/view', $uri->getPath());
        $this->assertEquals('id=5', $uri->getQuery());
        $this->assertEquals('post-12', $uri->getFragment());
        $this->assertEquals('', $uri->getUserInfo());
        $this->assertEquals($urlStr, (string)$uri);

        // Immutable mutators test return self
        $this->assertSame($uri, $uri->withScheme('http'));
        $this->assertSame($uri, $uri->withHost('other.com'));
        $this->assertSame($uri, $uri->withPort(80));
        $this->assertSame($uri, $uri->withPath('/'));
        $this->assertSame($uri, $uri->withQuery('a=b'));
        $this->assertSame($uri, $uri->withFragment('top'));
        $this->assertSame($uri, $uri->withUserInfo('user'));
    }

    public function testCustomExceptions(): void
    {
        $pEx = new PersistenceException('Database lock failed', 500);
        $this->assertEquals('Database lock failed', $pEx->getMessage());

        $rlEx = new RateLimitExceededException(60, 'Too many requests');
        $this->assertEquals('Too many requests', $rlEx->getMessage());
        $this->assertEquals(429, $rlEx->getStatusCode());
    }
}
