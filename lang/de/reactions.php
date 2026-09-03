<?php

declare(strict_types=1);

return [
    'title' => 'Reaktionen',
    'types' => [
        'like' => 'Gefällt mir',
        'love' => 'Liebe',
        'insightful' => 'Aufschlussreich',
        'funny' => 'Lustig',
        'celebrate' => 'Feiern',
        'support' => 'Unterstützen',
    ],
    'messages' => [
        'added' => 'Reaktion erfolgreich hinzugefügt.',
        'removed' => 'Reaktion erfolgreich entfernt.',
    ],
    'errors' => [
        'invalid_type' => 'Der ausgewählte Reaktionstyp ist ungültig.',
        'disabled' => 'Beitragsreaktionen sind derzeit deaktiviert.',
        'failed' => 'Reaktion konnte nicht verarbeitet werden.',
    ],
];
