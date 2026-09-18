<?php

declare(strict_types=1);

namespace Tests\Unit\View\Components\Custom;

use App\View\Components\Custom\AccordionComponent;
use PHPUnit\Framework\TestCase;

class AccordionComponentTest extends TestCase
{
    public function testMetadata(): void
    {
        $comp = new AccordionComponent();
        self::assertSame('custom-accordion', $comp->getName());
        self::assertSame('content', $comp->getCategory());
        self::assertSame('fa-bars-staggered', $comp->getIcon());

        $defaults = $comp->getDefaultProps();
        self::assertArrayHasKey('title', $defaults);
        self::assertArrayHasKey('content', $defaults);
        self::assertArrayHasKey('expanded', $defaults);
        self::assertArrayHasKey('variant', $defaults);

        $editable = $comp->getEditableProps();
        self::assertSame('text', $editable['title']);
        self::assertSame('textarea', $editable['content']);
        self::assertSame('toggle', $editable['expanded']);
        self::assertStringStartsWith('select:', $editable['variant']);
    }

    public function testRenderCollapsedAccordion(): void
    {
        $comp = new AccordionComponent();
        $html = $comp->render([
            'title' => 'FAQ Question 1',
            'content' => 'Answer to FAQ 1',
            'expanded' => false,
        ]);

        self::assertStringContainsString('<details', $html);
        self::assertStringNotContainsString('<details open', $html);
        self::assertStringContainsString('FAQ Question 1', $html);
        self::assertStringContainsString('Answer to FAQ 1', $html);
    }

    public function testRenderExpandedAccordion(): void
    {
        $comp = new AccordionComponent();
        $html = $comp->render([
            'title' => 'Opened Accordion',
            'content' => 'Content inside opened',
            'expanded' => true,
        ]);

        self::assertStringContainsString('<details class=\'group', $html);
        self::assertStringContainsString('open', $html);
        self::assertStringContainsString('Opened Accordion', $html);
    }
}
