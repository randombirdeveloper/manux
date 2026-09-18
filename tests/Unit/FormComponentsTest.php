<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class FormComponentsTest extends TestCase
{
    public function testRenderFormInputBasic(): void
    {
        $html = render_form_input([
            'id' => 'test-id',
            'name' => 'username',
            'type' => 'text',
            'value' => 'johndoe',
            'placeholder' => 'Enter username',
            'required' => true,
        ]);

        self::assertStringContainsString('id="test-id"', $html);
        self::assertStringContainsString('name="username"', $html);
        self::assertStringContainsString('type="text"', $html);
        self::assertStringContainsString('value="johndoe"', $html);
        self::assertStringContainsString('placeholder="Enter username"', $html);
        self::assertStringContainsString('required', $html);
        self::assertStringNotContainsString('input-icon-wrapper', $html);
    }

    public function testRenderFormInputWithLeadingIcon(): void
    {
        $html = render_form_input([
            'id' => 'user-input',
            'name' => 'user',
            'icon' => 'fa-solid fa-user',
        ]);

        self::assertStringContainsString('input-icon-wrapper', $html);
        self::assertStringContainsString('input-icon-lead', $html);
        self::assertStringContainsString('input-with-icon', $html);
        self::assertStringContainsString('class="fa-solid fa-user"', $html);
    }

    public function testRenderFormInputWithShorthandIcon(): void
    {
        $html = render_form_input([
            'id' => 'envelope-input',
            'name' => 'email',
            'icon' => 'envelope',
        ]);

        self::assertStringContainsString('input-icon-lead', $html);
        self::assertStringContainsString('class="fa-solid fa-envelope"', $html);
    }

    public function testRenderFormInputWithSvgIcon(): void
    {
        $svg = '<svg viewBox="0 0 24 24"><path d="M0 0h24v24H0z"/></svg>';
        $html = render_form_input([
            'id' => 'svg-input',
            'name' => 'custom',
            'icon' => $svg,
        ]);

        self::assertStringContainsString('input-icon-lead', $html);
        self::assertStringContainsString($svg, $html);
    }

    public function testRenderFormInputWithTrailingIcon(): void
    {
        $html = render_form_input([
            'id' => 'trail-input',
            'name' => 'search',
            'icon' => 'magnifying-glass',
            'trail_icon' => 'xmark',
        ]);

        self::assertStringContainsString('input-with-icon', $html);
        self::assertStringContainsString('input-with-trail', $html);
        self::assertStringContainsString('input-icon-lead', $html);
        self::assertStringContainsString('input-icon-trail', $html);
        self::assertStringContainsString('fa-magnifying-glass', $html);
        self::assertStringContainsString('fa-xmark', $html);
    }

    public function testRenderFormInputLabelAndErrors(): void
    {
        $html = render_form_input([
            'id' => 'email-field',
            'name' => 'email',
            'label' => 'Email Address',
            'required' => true,
            'help' => 'We will not share your email',
            'error' => 'Invalid email address',
        ]);

        self::assertStringContainsString('<label for="email-field"', $html);
        self::assertStringContainsString('Email Address', $html);
        self::assertStringContainsString('form-label-required', $html);
        self::assertStringContainsString('We will not share your email', $html);
        self::assertStringContainsString('Invalid email address', $html);
        self::assertStringContainsString('form-error', $html);
    }

    public function testRenderFormInputWithoutWrap(): void
    {
        $html = render_form_input([
            'id' => 'standalone',
            'name' => 'standalone',
            'label' => 'Hidden Label',
            'wrap' => false,
        ]);

        self::assertStringNotContainsString('form-group', $html);
        self::assertStringNotContainsString('<label', $html);
        self::assertStringStartsWith('<input ', $html);
    }

    public function testRenderFormTextareaWithIcon(): void
    {
        $html = render_form_textarea([
            'id' => 'bio',
            'name' => 'bio',
            'label' => 'Biography',
            'value' => 'Hello world',
            'icon' => 'fa-solid fa-pen',
            'rows' => 5,
        ]);

        self::assertStringContainsString('input-icon-wrapper has-textarea', $html);
        self::assertStringContainsString('input-icon-lead', $html);
        self::assertStringContainsString('fa-pen', $html);
        self::assertStringContainsString('input-with-icon', $html);
        self::assertStringContainsString('rows="5"', $html);
        self::assertStringContainsString('Hello world</textarea>', $html);
    }

    public function testRenderFormCheckboxBasic(): void
    {
        $html = render_form_checkbox([
            'id' => 'terms',
            'name' => 'agree_terms',
            'value' => '1',
            'checked' => true,
        ]);

        self::assertStringContainsString('type="checkbox"', $html);
        self::assertStringContainsString('id="terms"', $html);
        self::assertStringContainsString('name="agree_terms"', $html);
        self::assertStringContainsString('value="1"', $html);
        self::assertStringContainsString('checked', $html);
        self::assertStringContainsString('class="form-checkbox"', $html);
    }

    public function testRenderFormCheckboxWithLabelAndDescription(): void
    {
        $html = render_form_checkbox([
            'id' => 'visitors',
            'name' => 'show_visitors',
            'label' => 'Show visitors',
            'description' => 'Allow other users to see you visited',
            'required' => true,
        ]);

        self::assertStringContainsString('class="custom-control-label"', $html);
        self::assertStringContainsString('Show visitors', $html);
        self::assertStringContainsString('form-label-required', $html);
        self::assertStringContainsString('Allow other users to see you visited', $html);
    }

    public function testRenderFormCheckboxSwitch(): void
    {
        $html = render_form_checkbox([
            'id' => 'night-mode',
            'name' => 'night_mode',
            'switch' => true,
            'label' => 'Night Mode',
        ]);

        self::assertStringContainsString('class="form-switch"', $html);
        self::assertStringContainsString('Night Mode', $html);
    }

    public function testRenderFormRadioBasic(): void
    {
        $html = render_form_radio([
            'id' => 'radio-opt-1',
            'name' => 'choice',
            'value' => 'alpha',
            'checked' => true,
        ]);

        self::assertStringContainsString('type="radio"', $html);
        self::assertStringContainsString('id="radio-opt-1"', $html);
        self::assertStringContainsString('name="choice"', $html);
        self::assertStringContainsString('value="alpha"', $html);
        self::assertStringContainsString('checked', $html);
        self::assertStringContainsString('class="form-radio"', $html);
    }

    public function testRenderFormRadioCard(): void
    {
        $html = render_form_radio([
            'id' => 'tab-community',
            'name' => 'feed_tab',
            'value' => 'community',
            'label' => 'Community Feed',
            'description' => 'Explore the latest community topics',
            'checked' => true,
            'card' => true,
        ]);

        self::assertStringContainsString('class="custom-radio-card"', $html);
        self::assertStringContainsString('Community Feed', $html);
        self::assertStringContainsString('Explore the latest community topics', $html);
        self::assertStringContainsString('class="form-radio"', $html);
    }
}
