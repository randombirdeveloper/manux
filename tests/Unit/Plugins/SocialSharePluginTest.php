<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins;

use App\Core\Container;
use App\Plugins\SocialSharePlugin\Services\SocialShareService;
use App\Plugins\SocialSharePlugin\SocialSharePlugin;
use PHPUnit\Framework\TestCase;

final class SocialSharePluginTest extends TestCase
{
    private SocialShareService $service;
    private SocialSharePlugin $plugin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new SocialShareService();
        $this->plugin = new SocialSharePlugin();
        SocialShareService::setEnabledPlatforms([
            'whatsapp',
            'twitter',
            'telegram',
            'facebook',
            'linkedin',
            'reddit',
            'email',
            'copy_link',
        ]);
        $this->plugin->attach();
    }

    protected function tearDown(): void
    {
        $this->plugin->attach();
        SocialShareService::setEnabledPlatforms([
            'whatsapp',
            'twitter',
            'telegram',
            'facebook',
            'linkedin',
            'reddit',
            'email',
            'copy_link',
        ]);
        parent::tearDown();
    }

    public function testPluginMetadata(): void
    {
        self::assertSame('SocialSharePlugin', $this->plugin->getName());
        self::assertSame('social_share', $this->plugin->getSlug());
        self::assertSame('1.0.0', $this->plugin->getVersion());
        self::assertSame('Manux Core Team', $this->plugin->getAuthor());
        self::assertNotEmpty($this->plugin->getDescription());
        self::assertSame([], $this->plugin->getMigrations());
    }

    public function testAttachAndDetachLifecycle(): void
    {
        self::assertTrue(SocialSharePlugin::isAttached());
        $rendered = SocialSharePlugin::render('https://example.com/topic', 'My Topic');
        self::assertNotEmpty($rendered);

        $this->plugin->detach();
        self::assertFalse(SocialSharePlugin::isAttached());
        self::assertSame('', SocialSharePlugin::render('https://example.com/topic', 'My Topic'));

        $this->plugin->attach();
        self::assertTrue(SocialSharePlugin::isAttached());
        self::assertNotEmpty(SocialSharePlugin::render('https://example.com/topic', 'My Topic'));
    }

    public function testContainerRegistrationAndBoot(): void
    {
        $container = new Container();
        $this->plugin->register($container);
        $this->plugin->boot($container);

        self::assertTrue($container->has(SocialShareService::class));
        $resolved = $container->make(SocialShareService::class);
        self::assertInstanceOf(SocialShareService::class, $resolved);
    }

    public function testPlatformUrlGeneration(): void
    {
        $url = 'https://example.com/threads/tech-news?page=2';
        $title = 'Awesome Topic & Discussion';

        $waUrl = $this->service->buildShareUrl('whatsapp', $url, $title);
        self::assertStringContainsString('https://api.whatsapp.com/send?text=', $waUrl);
        self::assertStringContainsString(rawurlencode($title), $waUrl);
        self::assertStringContainsString(rawurlencode($url), $waUrl);

        $twitterUrl = $this->service->buildShareUrl('twitter', $url, $title);
        self::assertStringContainsString('https://twitter.com/intent/tweet?', $twitterUrl);
        self::assertStringContainsString(rawurlencode($url), $twitterUrl);
        self::assertStringContainsString(rawurlencode($title), $twitterUrl);

        $tgUrl = $this->service->buildShareUrl('telegram', $url, $title);
        self::assertStringContainsString('https://t.me/share/url?', $tgUrl);
        self::assertStringContainsString(rawurlencode($url), $tgUrl);

        $fbUrl = $this->service->buildShareUrl('facebook', $url, $title);
        self::assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u=', $fbUrl);
        self::assertStringContainsString(rawurlencode($url), $fbUrl);

        $liUrl = $this->service->buildShareUrl('linkedin', $url, $title);
        self::assertStringContainsString('https://www.linkedin.com/sharing/share-offsite/?url=', $liUrl);
        self::assertStringContainsString(rawurlencode($url), $liUrl);

        $redditUrl = $this->service->buildShareUrl('reddit', $url, $title);
        self::assertStringContainsString('https://reddit.com/submit?', $redditUrl);
        self::assertStringContainsString(rawurlencode($url), $redditUrl);

        $emailUrl = $this->service->buildShareUrl('email', $url, $title);
        self::assertStringContainsString('mailto:?subject=', $emailUrl);
        self::assertStringContainsString(rawurlencode($title), $emailUrl);
        self::assertStringContainsString(rawurlencode($url), $emailUrl);

        $copyLinkUrl = $this->service->buildShareUrl('copy_link', $url, $title);
        self::assertSame('', $copyLinkUrl);
    }

    public function testConfigurablePlatformsFilter(): void
    {
        SocialShareService::setEnabledPlatforms(['whatsapp', 'email', 'copy_link']);
        $enabled = SocialShareService::getEnabledPlatforms();
        self::assertSame(['whatsapp', 'email', 'copy_link'], $enabled);

        $items = $this->service->getShareItems('https://example.com', 'Title');
        self::assertCount(3, $items);
        self::assertSame('whatsapp', $items[0]['key']);
        self::assertSame('email', $items[1]['key']);
        self::assertSame('copy_link', $items[2]['key']);

        $dropdownHtml = $this->service->renderDropdown('https://example.com', 'Title');
        self::assertStringContainsString('fa-whatsapp', $dropdownHtml);
        self::assertStringContainsString('fa-envelope', $dropdownHtml);
        self::assertStringContainsString('data-action=\'copy-share-url\'', $dropdownHtml);
        self::assertStringNotContainsString('fa-x-twitter', $dropdownHtml);
        self::assertStringNotContainsString('fa-facebook-f', $dropdownHtml);
    }

    public function testRenderDropdownHtmlStructure(): void
    {
        $targetUrl = 'https://example.com/topic-1';
        $title = 'My Test Thread';

        $html = $this->service->renderDropdown($targetUrl, $title);

        self::assertStringContainsString('class=\'thread-share-dropdown\'', $html);
        self::assertStringContainsString('id=\'thread-share-dropdown\'', $html);
        self::assertStringContainsString('role=\'menu\'', $html);
        self::assertStringContainsString('data-action=\'copy-share-url\'', $html);
        self::assertStringContainsString('target=\'_blank\'', $html);
        self::assertStringContainsString('rel=\'noopener noreferrer\'', $html);
    }

    public function testXssSanitizationInRenderDropdown(): void
    {
        $maliciousUrl = 'https://example.com/<script>alert(1)</script>';
        $maliciousTitle = 'Test <script>alert("xss")</script>';

        $html = $this->service->renderDropdown($maliciousUrl, $maliciousTitle);

        self::assertStringNotContainsString('<script>', $html);
        self::assertStringNotContainsString('</script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
    }
}
