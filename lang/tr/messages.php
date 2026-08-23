<?php

declare(strict_types=1);

return [
    'framework_active' => 'Kurumsal Forum Framework Aktif',
    'welcome' => ':app_name uygulamasına hoş geldiniz',
    'error' => [
        'not_found' => 'Kaynak bulunamadı',
        'unauthorized' => 'Yetkisiz erişim',
        'csrf_token_mismatch' => 'CSRF güvenlik doğrulama simgesi eşleşmedi.',
        'too_many_requests' => 'Çok fazla istek gönderdiniz. Lütfen daha sonra tekrar deneyiniz.',
        'validation_failed' => 'Gönderilen veriler doğrulamadan geçemedi.',
        'job_failed' => 'Arka plan görevi çalıştırılırken hata oluştu.',
        'forbidden' => 'Bu işlemi gerçekleştirmek için yetkiniz yok.',
        'internal_server_error' => 'Bir iç sunucu hatası meydana geldi.',
    ],
    'validation' => [
        'required' => ':attribute alanı doldurulmalıdır.',
        'email' => ':attribute alanı geçerli bir e-posta adresi olmalıdır.',
        'min' => ':attribute alanı en az :min karakter olmalıdır.',
        'max' => ':attribute alanı en fazla :max karakter olabilir.',
        'unique' => ':attribute değeri daha önce alınmış.',
    ],
    'queue' => [
        'job_queued' => 'Görev başarıyla kuyruğa eklendi.',
        'job_processed' => 'Görev başarıyla işlendi.',
    ],
    'notifications' => [
        'thread_created' => 'Yeni konu oluşturuldu: :title',
        'post_replied' => ':user konunuza cevap yazdı',
    ],
];
