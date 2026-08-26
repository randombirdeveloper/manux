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

        assert(str_contains($html, 'SEO Test Page'));
        assert(str_contains($html, 'application/ld+json'));
    }

    public function testFormComponentsRegistrationAndRendering(): void
    {
        $registry = ComponentRegistry::getInstance();
        $input = new InputComponent();
        $btn = new ButtonComponent();

        $registry->register($input);
        $registry->register($btn);

        assert($registry->get('form-input') !== null);
        assert($registry->get('form-button') !== null);

        $inputHtml = $input->render([
            'name' => 'email',
            'label' => 'Email Address',
            'type' => 'email',
        ]);

        assert(str_contains($inputHtml, 'Email Address'));
        assert(str_contains($inputHtml, 'type=\'email\''));

        $btnHtml = $btn->render([
            'label' => 'Send Message',
            'variant' => 'primary',
        ]);

        assert(str_contains($btnHtml, 'Send Message'));
        assert(str_contains($btnHtml, 'btn--primary'));
    }
}
