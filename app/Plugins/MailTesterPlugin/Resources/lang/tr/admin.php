<?php

declare(strict_types=1);

return  [
  'modules' =>
   [
    'mail_test' =>
     [
      'driver' => 'Sürücü',
      'encryption' => 'Şifreleme',
      'from_address' => 'Gönderen Adresi',
      'host' => 'Sunucu',
      'port' => 'Port',
      'preview_body' => 'Bu e-posta SMTP ayarlarınızın çalıştığını doğrulamak için otomatik olarak gönderilmiştir.',
      'preview_subject' => 'Forum SMTP Testi',
      'recipient' => 'Alıcı Adresi',
      'send_test' => 'Test E-Postası Gönder',
      'smtp_config' => 'SMTP Yapılandırması',
      'subject' => 'Konu',
      'test_failed' => 'Test e-postası gönderilemedi.',
      'test_success' => 'Test e-postası başarıyla gönderildi.',
      'title' => 'E-Posta & SMTP Tanı Aracı',
    ],
  ],
];
