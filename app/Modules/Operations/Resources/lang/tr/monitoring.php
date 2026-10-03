<?php

declare(strict_types=1);

return [
    'alert_error_rate_high' => 'HTTP hata oranı eşiği aşıldı: %:rate (Eşik: %:threshold)',
    'alert_web_latency_high' => 'Web P95 yanıt süresi eşiği aşıldı: :p95 ms (Eşik: :threshold ms)',
    'alert_api_latency_high' => 'API P95 yanıt süresi eşiği aşıldı: :p95 ms (Eşik: :threshold ms)',
    'alert_queue_lag_high' => 'Kuyruk gecikmesi eşiği aşıldı: :lag sn (Eşik: :threshold sn)',
    'alert_outbox_dead_letters' => 'Outbox işleminde çözümlenemeyen :count ölü mektup (dead-letter) tespit edildi',
    'alerts_detected' => 'Sistem telemetrisinde :count adet uyarı tespit edildi',
    'telemetry_event' => 'Telemetri olayı kaydedildi',
];
