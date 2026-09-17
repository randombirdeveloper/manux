<?php

declare(strict_types=1);

namespace App\Settings;

final class DefaultSettingsSchema
{
    public const array DEFINITIONS = [
        'site_name' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_name',
            'default' => 'Manux',
        ],
        'site_url' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_url',
            'default' => 'http://localhost:8080',
        ],
        'site_description' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.site_description',
            'default' => '',
        ],
        'site_footer_text' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.site_footer_text',
            'default' => '',
        ],
        'footer_background_image' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.footer_background_image',
            'default' => '',
        ],
        'site_keywords' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_keywords',
            'default' => '',
        ],
        'site_author' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.site_author',
            'default' => '',
        ],
        'pwa_mode' => [
            'type' => 'select',
            'label' => 'admin.modules.settings.pwa_mode',
            'options' => [
                'install_only' => 'admin.modules.settings.pwa_mode_install_only',
                'offline' => 'admin.modules.settings.pwa_mode_offline',
            ],
            'default' => 'install_only',
        ],
        'assets_dir' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.assets_dir',
            'default' => 'assets',
        ],
        'themes_dir' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.themes_dir',
            'default' => 'themes',
        ],
        'admin_route_prefix' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.admin_route_prefix',
            'default' => 'admin',
        ],
        'demo_mode' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.demo_mode',
            'default' => false,
        ],
        'custom_404_title' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.custom_404_title',
            'default' => 'admin.login.not_found_title',
        ],
        'custom_404_content' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.custom_404_content',
            'default' => 'admin.login.not_found_desc',
        ],
        'custom_404_css' => [
            'type' => 'textarea',
            'label' => 'admin.modules.settings.custom_404_css',
            'default' => '',
        ],
        'registration_open' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.registration_open',
            'default' => true,
        ],
        'registration_closed_reason' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.registration_reason',
            'default' => 'admin.modules.settings.registration_default_reason',
        ],
        'registration_email_verification_required' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.registration_email_verification_required',
            'default' => false,
        ],
        'email_change_verification_required' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.email_change_verification_required',
            'default' => true,
        ],
        'terms_service_url' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.terms_service_url',
            'default' => '',
        ],
        'privacy_policy_url' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.privacy_policy_url',
            'default' => '',
        ],
        'terms_acceptance_required' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.terms_acceptance_required',
            'default' => false,
        ],
        'terms_version' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.terms_version',
            'default' => 'v1.0',
        ],
        'maintenance_mode' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.maintenance_mode',
            'default' => false,
        ],
        'maintenance_mode_reason' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.maintenance_reason',
            'default' => 'admin.modules.settings.maintenance_default_reason',
        ],
        'threads_per_page' => [
            'type' => 'number',
            'label' => 'admin.modules.settings.threads_per_page',
            'default' => 20,
        ],
        'default_member_role_id' => [
            'type' => 'role_select',
            'label' => 'admin.modules.settings.default_member_role',
            'default' => 5,
        ],
        'default_guest_role_id' => [
            'type' => 'role_select',
            'label' => 'admin.modules.settings.default_guest_role',
            'default' => 7,
        ],
        'default_banned_role_id' => [
            'type' => 'role_select',
            'label' => 'admin.modules.settings.default_banned_role',
            'default' => 6,
        ],
        'two_factor_required' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.two_factor_required',
            'default' => false,
        ],
        'social_links_data' => [
            'type' => 'textarea',
            'label' => 'admin.modules.social.title',
            'default' => '',
        ],
        'social_github' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.social_github',
            'default' => '',
        ],
        'social_twitter' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.social_twitter',
            'default' => '',
        ],
        'social_linkedin' => [
            'type' => 'text',
            'label' => 'admin.modules.settings.social_linkedin',
            'default' => '',
        ],
        'profile_visitor_limit' => [
            'type' => 'number',
            'label' => 'admin.modules.settings.profile_visitor_limit',
            'default' => 20,
        ],
        'birthday_format' => [
            'type' => 'select',
            'label' => 'admin.modules.settings.birthday_format',
            'options' => [
                'd.m.Y' => 'admin.modules.settings.birthday_format_dmy_dot',
                'm/d/Y' => 'admin.modules.settings.birthday_format_mdy_slash',
                'Y-m-d' => 'admin.modules.settings.birthday_format_ymd_dash',
                'd F Y' => 'admin.modules.settings.birthday_format_dfy',
            ],
            'default' => 'd.m.Y',
        ],
        'birthday_show_age' => [
            'type' => 'boolean',
            'label' => 'admin.modules.settings.birthday_show_age',
            'default' => true,
        ],
    ];
}
