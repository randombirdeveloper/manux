<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\View\Components\ComponentRegistry;
use App\View\Components\Form\ButtonComponent;
use App\View\Components\Form\InputComponent;
use App\View\Components\SeoMetaComponent;

class FormAndSeoComponentsTest extends TestCase
{
    public function testSeoMetaComponentRendering(): void
    {
        $seo = new SeoMetaComponent();
        $html = $seo->render([
            'meta_title' => 'SEO Test Page',
            'meta_description' => 'SEO Description Test',
        ]);

        $this->assertTrue(str_contains($html, 'SEO Test Page'));
        $this->assertTrue(str_contains($html, 'application/ld+json'));
    }

    public function testFormComponentsRegistrationAndRendering(): void
    {
        $registry = ComponentRegistry::getInstance();
        $input = new InputComponent();
        $btn = new ButtonComponent();

        $registry->register($input);
        $registry->register($btn);

        $this->assertTrue($registry->get('form-input') !== null);
        $this->assertTrue($registry->get('form-button') !== null);

        $inputHtml = $input->render([
            'name' => 'email',
            'label' => 'Email Address',
            'type' => 'email',
        ]);

        $this->assertTrue(str_contains($inputHtml, 'Email Address'));
        $this->assertTrue(str_contains($inputHtml, 'type="email"') || str_contains($inputHtml, "type='email'"));

        $btnHtml = $btn->render([
            'label' => 'Send Message',
            'variant' => 'primary',
        ]);

        $this->assertTrue(str_contains($btnHtml, 'Send Message'));
        $this->assertTrue(str_contains($btnHtml, 'btn--primary'));
    }
}
