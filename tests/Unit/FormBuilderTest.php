<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Form\FormBuilder;
use App\Form\FormField;

class FormBuilderTest extends TestCase
{
    public function testCustomSelectDoesNotRenderRawOptionMarkup(): void
    {
        $html = FormBuilder::create()
            ->select('status', [
                'active' => [
                    'label' => 'Active',
                    'icon' => 'fa-circle-check',
                    'icon_html' => '<img src=x onerror=alert(1)>',
                    'svg' => '<svg onload=alert(1)></svg>',
                ],
            ])
            ->render();

        self::assertStringContainsString("data-option-icon='fa-circle-check'", $html);
        self::assertStringNotContainsString('onerror=', $html);
        self::assertStringNotContainsString('onload=', $html);
        self::assertStringNotContainsString('data-option-icon-html', $html);
        self::assertStringContainsString("role='combobox'", $html);
        self::assertStringContainsString("aria-expanded='false'", $html);
        self::assertStringContainsString("aria-controls='custom-select-status-", $html);
        self::assertStringContainsString("role='listbox'", $html);
        self::assertStringContainsString("role='option'", $html);
        self::assertStringContainsString("aria-selected='false'", $html);
    }

    public function testFormFieldContractCanBeAddedToBuilder(): void
    {
        $html = FormBuilder::create('/submit', 'POST')
            ->addField(new FormField('display_name', 'text', 'Display Name', 'Ada'))
            ->render();

        self::assertStringContainsString("name='display_name'", $html);
        self::assertStringContainsString('Display Name', $html);
        self::assertStringContainsString("value='Ada'", $html);
    }

    public function testFormBuilderFluentApiAndRendering(): void
    {
        $form = FormBuilder::create('/submit', 'POST')
            ->text('username', ['label' => 'Full Name', 'value' => 'John'])
            ->email('email', ['label' => 'Email'])
            ->select('role', ['1' => 'Admin', '2' => 'User'], ['value' => '1'])
            ->textarea('bio', ['rows' => 4])
            ->color('accent', ['value' => '#eb1536'])
            ->toggle('notifications', ['checked' => true])
            ->checkbox('terms', ['checked' => true]);

        $html = $form->render();

        $this->assertTrue(str_contains($html, '<form action=\'/submit\' method=\'POST\''), 'Form must render form tag with action and method');
        $this->assertTrue(str_contains($html, 'name=\'username\''), 'Form must render text input name');
        $this->assertTrue(str_contains($html, 'name=\'email\''), 'Form must render email input');
        $this->assertTrue(str_contains($html, 'name=\'role\''), 'Form must render select input');
        $this->assertTrue(str_contains($html, 'name=\'bio\''), 'Form must render textarea');
        $this->assertTrue(str_contains($html, 'type=\'color\''), 'Form must render color picker');
        $this->assertTrue(str_contains($html, 'bg-brand-600'), 'Form must include Tailwind brand classes');
    }
}
