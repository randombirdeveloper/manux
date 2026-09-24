<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Components\ComponentRegistry;
use PHPUnit\Framework\TestCase;

class AtomicHeaderFooterRegistryTest extends TestCase
{
    public function testDefaultContractsIncludeAtomicHeaderAndFooterComponents(): void
    {
        $registry = ComponentRegistry::getInstance();
        $registry->clear(true);

        $expectedHeaders = [
            'header-logo',
            'header-search',
            'header-nav',
            'header-mode-toggle',
            'header-style-panel',
            'header-language',
            'header-notifications',
            'header-messages',
            'header-account-menu',
        ];

        foreach ($expectedHeaders as $h) {
            $contract = $registry->getContract($h);
            $this->assertNotNull($contract, "Contract for {$h} should be registered");
            $this->assertSame('header', $contract->category);
        }

        $this->assertTrue($registry->isSingleton('header-logo'));
        $this->assertTrue($registry->isSingleton('header-search'));
        $this->assertTrue($registry->isSingleton('header-mode-toggle'));

        $expectedFooters = [
            'footer-section',
            'footer-row',
            'footer-column',
            'footer-brand',
            'footer-description',
            'footer-quick-links',
            'footer-social-links',
            'footer-newsletter',
            'footer-copyright',
        ];

        foreach ($expectedFooters as $f) {
            $contract = $registry->getContract($f);
            $this->assertNotNull($contract, "Contract for {$f} should be registered");
            $this->assertSame('footer', $contract->category);
        }

        $this->assertTrue($registry->isSingleton('footer-copyright'));
        $this->assertSame('container', $registry->getContract('footer-section')?->type);
        $this->assertSame('container', $registry->getContract('footer-row')?->type);
        $this->assertSame('container', $registry->getContract('footer-column')?->type);

        $socialContract = $registry->getContract('footer-social-links');
        $this->assertNotNull($socialContract);
        $this->assertArrayHasKey('links_order', $socialContract->editableProps);
        $this->assertSame('sortable-list', $socialContract->editableProps['links_order']);
    }
}
