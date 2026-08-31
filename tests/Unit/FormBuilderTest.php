<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use App\Form\FormBuilder;

class FormBuilderTest extends TestCase
{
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
