<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Core\Container;
use App\Domain\Entities\Category;
use App\I18n\Translator;

class TranslatableEntityTest extends TestCase
{
    public function testCategoryMultilingualTranslations(): void
    {
        $container = Container::getInstance();
        $translator = new Translator('tr', 'en');
        $container->instance(Translator::class, $translator);

        $category = new Category();
        $category->setTranslation('name', 'en', 'General Discussion');
        $category->setTranslation('name', 'tr', 'Genel Tartışma');
        $category->setTranslation('name', 'de', 'Allgemeine Diskussion');

        $this->assertTrue($category->getTranslation('name', 'tr') === 'Genel Tartışma', 'TR translation should be Genel Tartışma');
        $this->assertTrue($category->getTranslation('name', 'de') === 'Allgemeine Diskussion', 'DE translation should be Allgemeine Diskussion');
        $this->assertTrue($category->getTranslation('name', 'en') === 'General Discussion', 'EN translation should be General Discussion');

        
        $this->assertTrue($category->getTranslation('name') === 'Genel Tartışma', 'Default active locale translation should be TR');

        
        $this->assertTrue($category->getTranslation('name', 'fr') === 'General Discussion', 'FR locale should fallback to EN');
    }
}
