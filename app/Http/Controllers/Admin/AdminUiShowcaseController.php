<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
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
                'help' => 'Standard text input with leading icon and focus glow.',
                'value' => 'Stella Johnson',
                'required' => true,
                'icon' => 'fa-user',
            ])
            ->email('email', [
                'label' => 'Email Address',
                'placeholder' => 'stella@example.com',
                'help' => 'User email address for account notifications.',
                'icon' => 'fa-envelope',
            ])
            ->select('role', [
                '1' => 'Super Administrator',
                '2' => 'Forum Moderator',
                '3' => 'VIP Member',
                '4' => 'Content Editor',
                '5' => 'Guest Viewer',
            ], [
                'label' => 'Role (Searchable Select)',
                'value' => '1',
                'icon' => 'fa-user-shield',
                'searchable' => true,
            ])
            ->select('permissions', [
                'read' => 'Read Access',
                'write' => 'Write Access',
                'delete' => 'Delete Access',
                'admin' => 'Admin Panel',
                'moderate' => 'Moderation',
                'audit' => 'Audit Logs',
                'export' => 'Data Export',
                'import' => 'Data Import',
            ], [
                'label' => 'Permissions (Multi Select with Search)',
                'value' => ['read', 'write'],
                'icon' => 'fa-shield-halved',
                'multiple' => true,
                'searchable' => true,
                'help' => 'Select multiple permissions. Use the search to filter.',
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

        $demoTable = TableBuilder::create()
            ->addColumn('date', 'Date', function ($val) {
                return "<span class='font-mono text-dark-muted'>{$val}</span>";
            })
            ->addColumn('invoice', 'Invoice', function ($val) {
                return "<span class='font-bold text-white'>{$val}</span>";
            })
            ->addColumn('customer', 'Customer / User', function ($val) {
                return "<span class='text-slate-300'>{$val}</span>";
            })
            ->addColumn('amount', 'Amount', function ($val) {
                return "<span class='font-bold text-white'>{$val}</span>";
            })
            ->addColumn('status', 'Status', function ($val) {
                $color = $val === 'Paid' ? 'emerald' : ($val === 'Pending' ? 'amber' : 'rose');
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-{$color}-500/15 text-{$color}-400 border border-{$color}-500/30'>{$val}</span>";
            })
            ->addColumn('actions', 'Action', function ($val, $row) {
                return "<a href='#' class='bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-block'>Detail</a>";
            }, 'right')
            ->setRows([
                ['date' => '01 Jan 2026', 'invoice' => 'INV-0123', 'customer' => 'Stella Johnson', 'amount' => '$123', 'status' => 'Paid'],
                ['date' => '01 Jan 2026', 'invoice' => 'INV-0124', 'customer' => 'Jhon Doe', 'amount' => '$450', 'status' => 'Paid'],
                ['date' => '01 Jan 2026', 'invoice' => 'INV-0125', 'customer' => 'Admin User', 'amount' => '$890', 'status' => 'Pending'],
            ]);

        $html = $this->view->render('admin/ui-showcase', [
            'pageTitle' => $this->translator->trans('admin.nav.ui_showcase'),
            'activeRoute' => 'ui_showcase',
            'demoForm' => $demoForm,
            'demoTable' => $demoTable,
        ], 'admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}
