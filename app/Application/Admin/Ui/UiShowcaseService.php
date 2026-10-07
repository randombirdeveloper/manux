<?php

declare(strict_types=1);

namespace App\Application\Admin\Ui;

use App\Form\FormBuilder;
use App\I18n\Translator;
use App\Table\TableBuilder;

final class UiShowcaseService
{
    public function __construct(
        private readonly Translator $translator
    ) {
    }

    public function buildDemoForm(): FormBuilder
    {
        return FormBuilder::create(route('admin.ui_showcase'), 'POST')
            ->text('username', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.username_fullname'),
                'placeholder' => $this->translator->trans('admin.modules.ui_showcase.enter_text'),
                'help' => $this->translator->trans('admin.modules.ui_showcase.username_help'),
                'value' => $this->translator->trans('admin.modules.ui_showcase.demo_name'),
                'required' => true,
                'icon' => 'fa-user',
            ])
            ->email('email', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.email_address'),
                'placeholder' => $this->translator->trans('admin.modules.ui_showcase.email_placeholder'),
                'help' => $this->translator->trans('admin.modules.ui_showcase.email_help'),
                'icon' => 'fa-envelope',
            ])
            ->password('password_demo', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.password_label'),
                'placeholder' => $this->translator->trans('admin.modules.ui_showcase.password_placeholder'),
                'help' => $this->translator->trans('admin.modules.ui_showcase.password_help'),
            ])
            ->number('max_items', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.items_per_page'),
                'value' => 25,
                'attributes' => ['min' => 1, 'max' => 100, 'step' => 1],
                'help' => $this->translator->trans('admin.modules.ui_showcase.number_help'),
            ])
            ->select('role', [
                '1' => $this->translator->trans('admin.modules.roles.super_admin'),
                '2' => $this->translator->trans('admin.modules.roles.moderator'),
                '3' => $this->translator->trans('admin.modules.roles.vip_member'),
                '4' => $this->translator->trans('admin.modules.roles.admin'),
                '5' => $this->translator->trans('admin.modules.roles.member'),
            ], [
                'label' => $this->translator->trans('admin.modules.ui_showcase.role_searchable'),
                'value' => '1',
                'icon' => 'fa-user-shield',
                'searchable' => true,
            ])
            ->select('permissions', [
                'read' => $this->translator->trans('permissions.post.view'),
                'write' => $this->translator->trans('permissions.post.create'),
                'delete' => $this->translator->trans('permissions.post.delete'),
                'admin' => $this->translator->trans('permissions.system.admin_access'),
                'moderate' => $this->translator->trans('permissions.groups.moderation'),
                'audit' => $this->translator->trans('permissions.system.logs'),
            ], [
                'label' => $this->translator->trans('admin.modules.ui_showcase.permissions_multi'),
                'value' => ['read', 'write'],
                'icon' => 'fa-shield-halved',
                'multiple' => true,
                'searchable' => true,
                'help' => $this->translator->trans('admin.modules.ui_showcase.permissions_help'),
            ])
            ->range('volume_level', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.volume_level'),
                'value' => 70,
                'attributes' => ['min' => 0, 'max' => 100, 'step' => 5],
                'help' => $this->translator->trans('admin.modules.ui_showcase.range_help'),
            ])
            ->file('avatar_upload', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.avatar_upload'),
                'help' => $this->translator->trans('admin.modules.ui_showcase.file_help'),
            ])
            ->text('readonly_api_key', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.readonly_field'),
                'value' => 'API-KEY-PROD-88219-SECURE',
                'readonly' => true,
                'icon' => 'fa-key',
                'help' => $this->translator->trans('admin.modules.ui_showcase.readonly_help'),
            ])
            ->text('disabled_control', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.disabled_field'),
                'value' => $this->translator->trans('admin.modules.ui_showcase.disabled_value'),
                'disabled' => true,
                'icon' => 'fa-ban',
                'help' => $this->translator->trans('admin.modules.ui_showcase.disabled_help'),
            ])
            ->text('error_sample_field', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.field_with_error'),
                'value' => 'invalid-token-format',
                'error' => $this->translator->trans('admin.modules.ui_showcase.error_sample'),
                'icon' => 'fa-triangle-exclamation',
            ])
            ->text('clean_no_icon', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.no_icon_field'),
                'placeholder' => $this->translator->trans('admin.modules.ui_showcase.enter_text'),
                'icon' => false,
                'help' => $this->translator->trans('admin.modules.ui_showcase.no_icon_help'),
            ])
            ->textarea('bio', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.biography'),
                'placeholder' => $this->translator->trans('admin.modules.ui_showcase.enter_bio'),
                'rows' => 3,
                'value' => $this->translator->trans('admin.modules.ui_showcase.demo_bio'),
            ])
            ->color('primary_color', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.accent_color'),
                'value' => '#eb1536',
            ])
            ->radio('layout_mode', [
                'dark' => $this->translator->trans('admin.modules.ui_showcase.dark_mode'),
                'light' => $this->translator->trans('admin.modules.ui_showcase.light_mode'),
            ], [
                'label' => $this->translator->trans('admin.modules.ui_showcase.layout_variant'),
                'value' => 'dark',
            ])
            ->toggle('email_notifications', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.enable_email_notif'),
                'checked' => true,
            ])
            ->checkbox('agree_terms', [
                'label' => $this->translator->trans('admin.modules.ui_showcase.terms_accept'),
                'checked' => true,
            ]);
    }

    public function buildDemoTable(): TableBuilder
    {
        $paidText = sanitize($this->translator->trans('admin.common.paid'));
        $pendingText = sanitize($this->translator->trans('admin.common.pending'));
        $detailText = sanitize($this->translator->trans('admin.common.details'));

        return TableBuilder::create()
            ->addColumn('date', $this->translator->trans('admin.common.date'), function ($val) {
                return "<span class='font-mono text-dark-muted'>{$val}</span>";
            })
            ->addColumn('invoice', $this->translator->trans('admin.common.invoice'), function ($val) {
                return "<span class='font-bold text-white'>{$val}</span>";
            })
            ->addColumn('customer', $this->translator->trans('admin.common.user'), function ($val) {
                return "<span class='text-slate-300'>{$val}</span>";
            })
            ->addColumn('amount', $this->translator->trans('admin.common.amount'), function ($val) {
                return "<span class='font-bold text-white'>{$val}</span>";
            })
            ->addColumn('status', $this->translator->trans('admin.common.status'), function ($val) use ($paidText, $pendingText) {
                $statusLabel = $val === 'Paid' ? $paidText : $pendingText;
                $color = $val === 'Paid' ? 'emerald' : 'amber';
                return "<span class='px-2.5 py-1 rounded-full text-[10px] font-bold bg-{$color}-500/15 text-{$color}-400 border border-{$color}-500/30'>{$statusLabel}</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) use ($detailText) {
                return "<a href='#' class='bg-brand-600 hover:bg-brand-700 text-white font-semibold text-xs px-3.5 py-1.5 rounded-lg shadow-md shadow-brand-600/30 transition-all inline-block'>{$detailText}</a>";
            }, 'right')
            ->setRows([
                ['date' => '01 Jan 2026', 'invoice' => 'INV-0123', 'customer' => 'Stella Johnson', 'amount' => '$123', 'status' => 'Paid'],
                ['date' => '01 Jan 2026', 'invoice' => 'INV-0124', 'customer' => 'Jhon Doe', 'amount' => '$450', 'status' => 'Paid'],
                ['date' => '01 Jan 2026', 'invoice' => 'INV-0125', 'customer' => 'Admin User', 'amount' => '$890', 'status' => 'Pending'],
            ]);
    }
}
