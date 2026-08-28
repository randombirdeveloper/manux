<?php

declare(strict_types=1);

return [
    'honeypot' => [
        'name' => 'Honeypot Kimlik Doğrulama İzleyicisi',
        'author' => 'Manux Güvenlik Laboratuvarı',
    ],
    'social_media' => [
        'name' => 'Sosyal Medya Bağlantı Eklentisi',
        'description' => 'Güvenli platform enum yapısı ve tema kancaları ile dinamik sosyal medya entegrasyonu.',
        'author' => 'Forum Çekirdek Ekibi',
        'widget_title' => 'Bizi Takip Edin',
    ],
    'two_factor' => [
        'name' => 'İki Adımlı Doğrulama (2FA)',
        'author' => 'Güvenlik Laboratuvarı',
        'description' => 'Ayrık 2FA TOTP kimlik doğrulama ve acil kurtarma kodları eklentisi.',
        'setup_title' => 'İki Adımlı Doğrulama Kurulumu',
        'setup_subtitle' => 'Hesabınızı Google Authenticator veya uyumlu bir uygulama ile güvenceye alın.',
        'secret_key' => 'Gizli Anahtar',
        'recovery_codes' => 'Acil Durum Kurtarma Kodları',
        'recovery_codes_warning' => 'Bu kurtarma kodlarını bir parola yöneticisinde güvenle saklayın.',
        'enter_code' => '6 Haneli Kodu Girin',
        'confirm_and_activate' => 'Onayla ve Etkinleştir',
        'invalid_code' => 'Doğrulama kodu geçersiz veya süresi dolmuş.',
        'enabled_success' => 'İki adımlı doğrulama başarıyla etkinleştirildi!',
        'disabled_success' => 'İki adımlı doğrulama devre dışı bırakıldı.',
    ],
    'thread_seo' => [
        'name' => 'Konu SEO ve Meta Etiketleri',
        'author' => 'SEO Ekibi',
        'description' => 'Forum konuları için arama motoru meta verilerini otomatik olarak optimize eder.',
        'section_title' => 'Arama Motoru Optimizasyonu (SEO)',
        'meta_title' => 'SEO Başlığı',
        'meta_description' => 'SEO Açıklaması',
        'meta_keywords' => 'SEO Anahtar Kelimeleri',
    ],
    'site_seo' => [
        'name' => 'Site Genel SEO ve OpenGraph',
        'author' => 'SEO Ekibi',
        'description' => 'Site geneli meta etiketleri, OpenGraph kartları, Twitter kartları ve JSON-LD şeması.',
        'admin_title' => 'Site SEO ve Meta Yönetimi',
        'admin_subtitle' => 'Site geneli OpenGraph, Twitter Kartları, robotlar ve JSON-LD yapısal verilerini yapılandırın.',
        'meta_title' => 'Varsayılan Meta Başlığı',
        'meta_description' => 'Varsayılan Meta Açıklaması',
        'meta_keywords' => 'Varsayılan Anahtar Kelimeler',
        'canonical_url' => 'Kanonik Site URL',
        'og_section' => 'OpenGraph ve Sosyal Paylaşım',
        'og_title' => 'OpenGraph Başlığı',
        'og_description' => 'OpenGraph Açıklaması',
        'og_image' => 'OpenGraph Görsel URL',
        'structured_data' => 'Yapısal Veri (JSON-LD)',
        'updated_success' => 'Site SEO ayarları başarıyla güncellendi.',
    ],
];
