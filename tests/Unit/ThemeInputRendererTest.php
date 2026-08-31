<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\View\Form\ThemeInputRenderer;
use PHPUnit\Framework\TestCase;

final class ThemeInputRendererTest extends TestCase
{
    public function testRenderInputTypes(): void
    {
        $text = ThemeInputRenderer::text('username', 'test_user', ['placeholder' => 'Enter username', 'required' => true]);
        $this->assertStringContainsString('type="text"', $text);
        $this->assertStringContainsString('name="username"', $text);
        $this->assertStringContainsString('value="test_user"', $text);
        $this->assertStringContainsString('placeholder="Enter username"', $text);
        $this->assertStringContainsString('required', $text);

        $pass = ThemeInputRenderer::password('password', ['id' => 'user-pass']);
        $this->assertStringContainsString('type="password"', $pass);
        $this->assertStringContainsString('name="password"', $pass);
        $this->assertStringContainsString('id="user-pass"', $pass);

        $email = ThemeInputRenderer::email('email', 'admin@forum.com');
        $this->assertStringContainsString('type="email"', $email);
        $this->assertStringContainsString('value="admin@forum.com"', $email);

        $url = ThemeInputRenderer::url('website', 'https://forum.com');
        $this->assertStringContainsString('type="url"', $url);
        $this->assertStringContainsString('value="https://forum.com"', $url);

        $number = ThemeInputRenderer::number('sort_order', 5);
        $this->assertStringContainsString('type="number"', $number);
        $this->assertStringContainsString('value="5"', $number);
    }

    public function testRenderTextareaAndSelect(): void
    {
        $textarea = ThemeInputRenderer::textarea('description', 'Forum description content', 4, ['placeholder' => 'Write here...']);
        $this->assertStringContainsString('name="description"', $textarea);
        $this->assertStringContainsString('rows="4"', $textarea);
        $this->assertStringContainsString('Forum description content', $textarea);
        $this->assertStringContainsString('placeholder="Write here..."', $textarea);

        $options = [
            '1' => 'First Choice',
            '2' => 'Second Choice',
        ];
        $select = ThemeInputRenderer::select('choice', $options, '2', ['id' => 'choice-select']);
        $this->assertStringContainsString('name="choice"', $select);
        $this->assertStringContainsString('id="choice-select"', $select);
        $this->assertStringContainsString('value="1"', $select);
        $this->assertStringContainsString('value="2" selected', $select);
        $this->assertStringContainsString('Second Choice', $select);
    }

    public function testRenderCheckboxAndGroupAndCard(): void
    {
        $checkbox = ThemeInputRenderer::checkbox('terms_accepted', true, ['label' => 'I accept terms']);
        $this->assertStringContainsString('type="checkbox"', $checkbox);
        $this->assertStringContainsString('name="terms_accepted"', $checkbox);
        $this->assertStringContainsString('checked', $checkbox);
        $this->assertStringContainsString('I accept terms', $checkbox);

        $field = ThemeInputRenderer::text('seo_title', 'SEO Title');
        $group = ThemeInputRenderer::group('SEO Title Label', $field, 'Help description here', true);
        $this->assertStringContainsString('SEO Title Label', $group);
        $this->assertStringContainsString('Help description here', $group);
        $this->assertStringContainsString('*', $group);

        $card = ThemeInputRenderer::card('SEO Card', 'fa-solid fa-magnifying-glass', $group);
        $this->assertStringContainsString('SEO Card', $card);
        $this->assertStringContainsString('fa-solid fa-magnifying-glass', $card);
        $this->assertStringContainsString($group, $card);
    }
}
