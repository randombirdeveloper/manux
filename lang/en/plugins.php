<?php

declare(strict_types=1);

return [
    'honeypot' => [
        'name' => 'Honeypot Authentication Monitor',
        'author' => 'Manux Security Lab',
    ],
    'social_media' => [
        'name' => 'Social Media Links Plugin',
        'description' => 'Dynamic social media integration with secure platform enum and theme hooks.',
        'author' => 'Forum Core Team',
        'widget_title' => 'Connect With Us',
    ],
    'two_factor' => [
        'name' => 'Two-Factor Authentication',
        'author' => 'Security Lab',
        'description' => 'Isolated 2FA TOTP authentication and emergency recovery codes plugin.',
        'setup_title' => 'Two-Factor Authentication Setup',
        'setup_subtitle' => 'Secure your account with Google Authenticator or compatible app.',
        'secret_key' => 'Secret Key',
        'recovery_codes' => 'Emergency Recovery Codes',
        'recovery_codes_warning' => 'Store these recovery codes safely in a password manager.',
        'enter_code' => 'Enter 6-Digit Code',
        'confirm_and_activate' => 'Confirm & Activate',
        'invalid_code' => 'The verification code is invalid or has expired.',
        'enabled_success' => 'Two-Factor Authentication has been successfully enabled!',
        'disabled_success' => 'Two-Factor Authentication has been disabled.',
    ],
    'thread_seo' => [
        'name' => 'Thread SEO & Meta Tags',
        'author' => 'SEO Team',
        'description' => 'Automatically optimizes search engine metadata for forum threads.',
        'section_title' => 'Search Engine Optimization (SEO)',
        'meta_title' => 'SEO Meta Title',
        'meta_description' => 'SEO Meta Description',
        'meta_keywords' => 'SEO Meta Keywords',
    ],
    'site_seo' => [
        'name' => 'Global Site SEO & OpenGraph',
        'author' => 'SEO Team',
        'description' => 'Site-wide metadata, OpenGraph tags, Twitter cards, and JSON-LD schema.',
        'admin_title' => 'Site SEO & Meta Management',
        'admin_subtitle' => 'Configure global OpenGraph, Twitter Cards, robots, and JSON-LD structured data.',
        'meta_title' => 'Default Meta Title',
        'meta_description' => 'Default Meta Description',
        'meta_keywords' => 'Default Meta Keywords',
        'canonical_url' => 'Canonical Site URL',
        'og_section' => 'OpenGraph & Social Sharing',
        'og_title' => 'OpenGraph Title',
        'og_description' => 'OpenGraph Description',
        'og_image' => 'OpenGraph Image URL',
        'structured_data' => 'Structured Data (JSON-LD)',
        'updated_success' => 'Site SEO settings updated successfully.',
    ],
];
