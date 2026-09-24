<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Form\FormBuilder;
use App\Form\FormField;
use PHPUnit\Framework\TestCase;

final class FormBuilderTest extends TestCase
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

        self::assertTrue(str_contains($html, '<form action=\'/submit\' method=\'POST\''), 'Form must render form tag with action and method');
        self::assertTrue(str_contains($html, 'name=\'username\''), 'Form must render text input name');
        self::assertTrue(str_contains($html, 'name=\'email\''), 'Form must render email input');
        self::assertTrue(str_contains($html, 'name=\'role\''), 'Form must render select input');
        self::assertTrue(str_contains($html, 'name=\'bio\''), 'Form must render textarea');
        self::assertTrue(str_contains($html, 'type=\'color\''), 'Form must render color picker');
        self::assertTrue(str_contains($html, 'bg-brand-600'), 'Form must include Tailwind brand classes');
    }

    public function testAutomaticIconResolutionAndOverrideAndDisable(): void
    {
        $autoHtml = FormBuilder::create('/test', 'POST')
            ->text('search', ['placeholder' => 'Search...'])
            ->render();
        self::assertStringContainsString('fa-magnifying-glass', $autoHtml);
        self::assertStringContainsString('admin-field-with-icon', $autoHtml);
        self::assertStringContainsString('admin-field--with-icon', $autoHtml);

        $overrideHtml = FormBuilder::create('/test', 'POST')
            ->text('search', ['icon' => 'fa-binoculars'])
            ->render();
        self::assertStringContainsString('fa-binoculars', $overrideHtml);

        $disabledIconHtml = FormBuilder::create('/test', 'POST')
            ->text('search', ['icon' => false])
            ->render();
        self::assertStringNotContainsString('admin-field-with-icon', $disabledIconHtml);
        self::assertStringNotContainsString('admin-field-icon', $disabledIconHtml);
    }

    public function testFieldGroupLabelAndRequiredAsterisk(): void
    {
        $html = FormBuilder::create('/test', 'POST')
            ->text('title', ['label' => 'Article Title', 'required' => true])
            ->text('subtitle', ['label' => 'Subtitle', 'required' => false])
            ->render();

        self::assertStringContainsString("<div class='admin-field-group'>", $html);
        self::assertStringContainsString("<label class='admin-field-label' for='field_title'>Article Title<span class='admin-field-required' aria-hidden='true'>*</span></label>", $html);
        self::assertStringContainsString("<label class='admin-field-label' for='field_subtitle'>Subtitle</label>", $html);
        self::assertStringNotContainsString("Subtitle<span class='admin-field-required'", $html);
    }

    public function testHelpAndErrorAriaAttributes(): void
    {
        $html = FormBuilder::create('/test', 'POST')
            ->text('email_address', [
                'label' => 'Email',
                'help' => 'We will never share your email',
                'error' => 'Invalid email address',
            ])
            ->render();

        self::assertStringContainsString("aria-describedby='field_email_address_help field_email_address_error'", $html);
        self::assertStringContainsString("aria-invalid='true'", $html);
        self::assertStringContainsString("<p id='field_email_address_error' class='admin-field-error' role='alert'>Invalid email address</p>", $html);
        self::assertStringContainsString("<p id='field_email_address_help' class='admin-field-help'>We will never share your email</p>", $html);
    }

    public function testSafeAttributesWithoutClobberingReserved(): void
    {
        $html = FormBuilder::create('/test', 'POST')
            ->text('username', [
                'attributes' => [
                    'data-test-id' => 'user-input',
                    'autocomplete' => 'username',
                    'readonly' => true,
                    'disabled' => true,
                    'name' => 'malicious_name',
                    'id' => 'malicious_id',
                    'class' => 'malicious-class',
                ],
            ])
            ->render();

        self::assertStringContainsString("data-test-id='user-input'", $html);
        self::assertStringContainsString("autocomplete='username'", $html);
        self::assertStringContainsString('disabled', $html);
        self::assertStringContainsString('readonly', $html);
        self::assertStringContainsString("name='username'", $html);
        self::assertStringNotContainsString("name='malicious_name'", $html);
        self::assertStringNotContainsString("id='malicious_id'", $html);
    }

    public function testSpecializedControlsFileColorRange(): void
    {
        $html = FormBuilder::create('/test', 'POST')
            ->file('avatar', ['accept' => '.jpg,.png'])
            ->range('volume', ['min' => 0, 'max' => 100, 'value' => '50'])
            ->color('primary_color', ['value' => '#eb1536'])
            ->render();

        self::assertStringContainsString('fb-upload-zone', $html);
        self::assertStringContainsString("accept='.jpg,.png'", $html);
        self::assertStringContainsString('admin-range-field', $html);
        self::assertStringContainsString("min='0'", $html);
        self::assertStringContainsString("max='100'", $html);
        self::assertStringContainsString('admin-color-field', $html);
        self::assertStringContainsString('#eb1536', $html);
    }

    public function testStandaloneAdminFieldHelper(): void
    {
        $html = render_admin_field('text', 'custom_title', [
            'label' => 'Custom Title',
            'required' => true,
            'placeholder' => 'Enter title...',
        ]);

        self::assertStringContainsString("name='custom_title'", $html);
        self::assertStringContainsString("<label class='admin-field-label' for='field_custom_title'>Custom Title<span class='admin-field-required' aria-hidden='true'>*</span></label>", $html);
        self::assertStringContainsString("placeholder='Enter title...'", $html);
        self::assertStringContainsString('admin-field', $html);
    }
}
