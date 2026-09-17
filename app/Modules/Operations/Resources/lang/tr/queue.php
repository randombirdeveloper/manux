<?php

declare(strict_types=1);

return [
    'heartbeat_failed' => 'Kuyruk çalışanı yaşam sinyali kaydedilemedi.',
    'job_processed' => 'Kuyruk işi işlendi.',
    'job_sent_to_dlq' => 'İş maksimum deneme sayısını aştı ve ölü mektup kuyruğuna (DLQ) taşındı.',
    'job_timed_out' => 'Kuyruk işi :seconds saniye sonra zaman aşımına uğradı.',
    'job_type_not_allowed' => 'Kuyruk işi türüne izin verilmiyor.',
    'memory_limit_exceeded' => 'Bellek sınırına ulaşıldığı için kuyruk işçisi durduruldu.',
    'purge_failed' => 'Başarısız kuyruk işleri temizlenemedi.',
    'record_failed' => 'Başarısız kuyruk işi kaydedilemedi.',
    'retry_failed' => 'Kuyruktaki iş yeniden denenemedi.',
    'worker_stopped_gracefully' => 'Kuyruk işçisi sorunsuz şekilde durduruldu.',
];
