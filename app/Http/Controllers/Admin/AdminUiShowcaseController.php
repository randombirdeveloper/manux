<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminUiShowcaseController
{
    private TemplateEngine $view;
    private Translator $translator;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->view = $view ?? new TemplateEngine();
        $this->translator = $translator ?? new Translator();
    }

    public function showcase(Psr7Request $request): Psr7Response
    {
        $demoForm = FormBuilder::create(route('admin.ui_showcase'), 'POST')
            ->text('username', [
                'label' => 'Username / Full Name',
                'placeholder' => 'Enter text...',
                'help' => 'Standard text input with Tailwind focus glow.',
                'value' => 'Stella Johnson',
                'required' => true,
            ])
            ->email('email', [
                'label' => 'Email Address',
                'placeholder' => 'stella@example.com',
                'help' => 'User email address for account notifications.',
            ])
            ->select('role', [
                '1' => 'Super Administrator',
                '2' => 'Forum Moderator',
                '3' => 'VIP Member',
            ], [
                'label' => 'Role & Group Select',
                'value' => '1',
            ])
            ->textarea('bio', [
                'label' => 'Biography / Signature',
                'placeholder' => 'Enter biography text...',
                'rows' => 3,
                'value' => 'Enterprise Forum Architect & Security Engineer',
            ])
            ->color('primary_color', [
                'label' => 'Theme Accent Color',
                'value' => '#eb1536',
            ])
            ->radio('layout_mode', [
                'dark' => 'Obsidian Dark Mode',
                'light' => 'Pure Light Mode',
            ], [
                'label' => 'Theme Layout Variant',
                'value' => 'dark',
            ])
            ->toggle('email_notifications', [
                'label' => 'Enable Email Notifications',
                'checked' => true,
            ])
            ->checkbox('agree_terms', [
                'label' => 'I accept security audit preferences and Terms of Service',
                'checked' => true,
            ]);

        $html = $this->view->render('admin/ui-showcase', [
            'pageTitle' => $this->translator->trans('admin.nav.ui_showcase'),
            'activeRoute' => 'ui_showcase',
            'demoForm' => $demoForm,
        ], 'admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
