<?php

declare(strict_types=1);

return [
    'title' => 'Reaksiyonlar',
    'types' => [
        'like' => 'Beğeni',
        'love' => 'Sevgi',
        'insightful' => 'Faydalı',
        'funny' => 'Komik',
        'celebrate' => 'Kutlama',
        'support' => 'Destek',
    ],
    'messages' => [
        'added' => 'Reaksiyon başarıyla eklendi.',
        'removed' => 'Reaksiyon başarıyla kaldırıldı.',
    ],
    'errors' => [
        'invalid_type' => 'Seçilen reaksiyon türü geçersizdir.',
        'disabled' => 'Gönderi reaksiyonları şu anda devre dışıdır.',
        'failed' => 'Reaksiyon işlenemedi.',
    ],
];
