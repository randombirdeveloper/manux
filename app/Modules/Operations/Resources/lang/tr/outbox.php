<?php

declare(strict_types=1);

return [
    'status' => [
        'pending' => 'Beklemede',
        'processed' => 'İşlendi',
        'failed' => 'Başarısız',
        'processing' => 'İşleniyor',
        'dead_letter' => 'Karantinada (Dead Letter)',
    ],
    'cli' => [
        'work_desc' => 'Outbox kuyruğundaki bekleyen olayları işler.',
        'starting' => 'Outbox işlemcisi başlatılıyor...',
        'processing_event' => 'Olay işleniyor: :event (:id)',
        'processed_count' => 'İşlenen olay sayısı: :count',
        'no_events' => 'İşlenecek olay bulunamadı.',
        'failed_event' => 'Olay işlenemedi: :id - Hata: :error',
        'dead_letter_event' => 'Olay karantinaya alındı: :id',
        'lease_renewed' => 'Lease yenilendi: :id',
    ],
    'errors' => [
        'invalid_payload' => 'Geçersiz olay payload formatı.',
        'unregistered_event' => 'Kayıtsız olay tipi: :type',
        'lease_expired' => 'Olay işlem lease süresi doldu veya token geçersiz.',
        'schema_version_mismatch' => 'Şema sürümü uyumsuzluğu.',
    ],
];
