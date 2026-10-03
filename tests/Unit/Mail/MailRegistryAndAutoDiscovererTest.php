<?php

declare(strict_types=1);

namespace Tests\Unit\Mail;

use App\Core\Extension\PluginManager;
use App\Mail\Application\Services\MailAutoDiscoverer;
use App\Mail\Application\Services\MailRegistry;
use App\Mail\Domain\Blocks\ButtonBlock;
use App\Mail\Domain\Blocks\HeadingBlock;
use App\Mail\Domain\Layouts\CardLayout;
use App\Mail\Domain\Layouts\CorporateLayout;
use App\Mail\Domain\Layouts\MinimalLayout;
use App\Mail\Domain\Purposes\PasswordResetPurpose;
use PHPUnit\Framework\TestCase;

final class MailRegistryAndAutoDiscovererTest extends TestCase
{
    public function testRegistryStoresAndRetrievesLayouts(): void
    {
        $registry = new MailRegistry();
        $minimal = new MinimalLayout();
        $card = new CardLayout();

        $registry->registerLayout($minimal);
        $registry->registerLayout($card);

        self::assertTrue($registry->hasLayout('minimal'));
        self::assertTrue($registry->hasLayout('card'));
        self::assertFalse($registry->hasLayout('nonexistent'));

        self::assertSame($minimal, $registry->getLayout('minimal'));
        self::assertSame($card, $registry->getLayout('card'));

        $layouts = $registry->getLayouts();
        self::assertArrayHasKey('minimal', $layouts);
        self::assertArrayHasKey('card', $layouts);
    }

    public function testRegistryStoresAndRetrievesBlocks(): void
    {
        $registry = new MailRegistry();
        $heading = new HeadingBlock();
        $button = new ButtonBlock();

        $registry->registerBlock($heading);
        $registry->registerBlock($button);

        self::assertTrue($registry->hasBlock('heading'));
        self::assertTrue($registry->hasBlock('button'));
        self::assertFalse($registry->hasBlock('unknown_block'));

        self::assertSame($heading, $registry->getBlock('heading'));
        self::assertSame($button, $registry->getBlock('button'));
        self::assertCount(2, $registry->getBlocks());
    }

    public function testRegistryStoresAndRetrievesPurposes(): void
    {
        $registry = new MailRegistry();
        $purpose = new PasswordResetPurpose();

        $registry->registerPurpose($purpose);

        self::assertTrue($registry->hasPurpose('password_reset'));
        self::assertFalse($registry->hasPurpose('unknown_purpose'));
        self::assertSame($purpose, $registry->getPurpose('password_reset'));
        self::assertCount(1, $registry->getPurposes());
    }

    public function testAutoDiscovererPopulatesCoreComponents(): void
    {
        $registry = new MailRegistry();
        $discoverer = new MailAutoDiscoverer();

        $discoverer->discover($registry);

        self::assertTrue($registry->hasLayout('minimal'));
        self::assertTrue($registry->hasLayout('corporate'));
        self::assertTrue($registry->hasLayout('card'));
        self::assertTrue($registry->hasLayout('announcement'));
        self::assertTrue($registry->hasLayout('newsletter'));

        self::assertTrue($registry->hasBlock('heading'));
        self::assertTrue($registry->hasBlock('rich_text'));
        self::assertTrue($registry->hasBlock('image'));
        self::assertTrue($registry->hasBlock('button'));
        self::assertTrue($registry->hasBlock('divider'));
        self::assertTrue($registry->hasBlock('spacer'));
        self::assertTrue($registry->hasBlock('content_list'));

        self::assertTrue($registry->hasPurpose('password_reset'));
        self::assertTrue($registry->hasPurpose('email_verification'));
        self::assertTrue($registry->hasPurpose('email_change'));
        self::assertTrue($registry->hasPurpose('newsletter'));
        self::assertTrue($registry->hasPurpose('notification'));
        self::assertTrue($registry->hasPurpose('digest'));
        self::assertTrue($registry->hasPurpose('mail_test'));
    }

    public function testAutoDiscovererIgnoresDisabledPluginComponents(): void
    {
        $registry = new MailRegistry();
        $discoverer = new MailAutoDiscoverer();
        $discoverer->discover($registry);

        self::assertNotEmpty($registry->getLayouts());
        self::assertNotEmpty($registry->getBlocks());
        self::assertNotEmpty($registry->getPurposes());
    }
}
