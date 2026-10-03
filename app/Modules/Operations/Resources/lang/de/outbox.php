<?php

declare(strict_types=1);

return [
    'status' => [
        'pending' => 'Ausstehend',
        'processed' => 'Verarbeitet',
        'failed' => 'Fehlgeschlagen',
        'processing' => 'Wird verarbeitet',
        'dead_letter' => 'Quarantäne (Dead Letter)',
    ],
    'cli' => [
        'work_desc' => 'Verarbeitet ausstehende Ereignisse aus der Outbox-Warteschlange.',
        'starting' => 'Outbox-Prozessor wird gestartet...',
        'processing_event' => 'Ereignis wird verarbeitet: :event (:id)',
        'processed_count' => 'Anzahl verarbeiteter Ereignisse: :count',
        'no_events' => 'Keine ausstehenden Ereignisse zur Verarbeitung gefunden.',
        'failed_event' => 'Ereignisverarbeitung fehlgeschlagen: :id - Fehler: :error',
        'dead_letter_event' => 'Ereignis in Quarantäne verschoben: :id',
        'lease_renewed' => 'Lease erneuert: :id',
    ],
    'errors' => [
        'invalid_payload' => 'Ungültiges Ereignis-Nutzdatenformat.',
        'unregistered_event' => 'Nicht registrierter Ereignistyp: :type',
        'lease_expired' => 'Ereignisverarbeitungs-Lease abgelaufen oder Token ungültig.',
        'schema_version_mismatch' => 'Schemaversionskonflikt.',
    ],
];
