<?php

declare(strict_types=1);

return array (
  'modules' => 
  array (
    'antispam' => 
    array (
      'abuse_detection_help' => 'Şüpheli tarayıcı başlıklarını, seri mesaj modellerini ve spam anahtar kelimelerini analiz eder.',
      'abuse_threshold' => 'Kötüye Kullanım Eşik Puanı (0-100)',
      'captcha_driver' => 'Doğrulama Motoru (Captcha)',
      'captcha_gd2' => 'GD2 Sunucu Taraflı Görsel Doğrulama (Harici Bağımlılıksız)',
      'captcha_none' => 'Devre Dışı (Doğrulama Yok)',
      'defense_modules' => 'Savunma Modülleri ve Captcha Ayarları',
      'enable_abuse_detection' => 'Bot ve Kötüye Kullanım Parmak İzi Algılamayı Etkinleştir',
      'enable_rate_limit' => 'İstek Sınırlamayı (Rate Limit) Etkinleştir',
      'max_per_minute' => 'Dakika Başına Maksimum İstek',
      'rate_limit_help' => 'IP ve kullanıcı başına ardışık istek sıklığını sınırlar.',
      'recaptcha_secret_key' => 'Google reCAPTCHA Gizli Anahtarı',
      'recaptcha_site_key' => 'Google reCAPTCHA Site Anahtarı',
      'subtitle' => 'Çok katmanlı spam filtrelerini, istek sınırlamalarını ve doğrulama motorunu yapılandırın.',
      'title' => 'Anti-Spam & Kötüye Kullanım Koruması',
    ),
  ),
);
