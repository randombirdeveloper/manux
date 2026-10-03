<?php

declare(strict_types=1);

return [
    'export_success' => 'Kullanıcı kişisel verileri başarıyla dışa aktarıldı.',
    'export_failed' => 'Kullanıcı kişisel verileri dışa aktarılamadı.',
    'purge_success' => 'Veri saklama politikası başarıyla çalıştırıldı: :count kayıt temizlendi.',
    'user_anonymized' => 'Kullanıcı verileri unutulma hakkı kapsamında başarıyla anonimleştirildi.',
    'user_deleted' => 'Kullanıcı verileri kalıcı olarak silindi.',
    'user_not_found' => 'Mevcut tenant kapsamında kullanıcı bulunamadı.',
    'cli' => [
        'export_desc' => 'Kullanıcı kişisel veri paketini dışa aktar (GDPR/KVKK)',
        'purge_desc' => 'Tenant verileri genelinde saklama politikası temizliğini çalıştır',
        'export_written' => 'Kişisel veri dosyaya aktarıldı: :path',
        'purge_summary' => 'Temizlenen denetim günlüğü: :audit, telemetri: :telemetry, oturumlar: :sessions, bildirimler: :notifications',
    ],
];
