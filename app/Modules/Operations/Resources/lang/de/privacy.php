<?php

declare(strict_types=1);

return [
    'export_success' => 'Personenbezogene Benutzerdaten erfolgreich exportiert.',
    'export_failed' => 'Export personenbezogener Benutzerdaten fehlgeschlagen.',
    'purge_success' => 'Aufbewahrungsrichtlinie erfolgreich ausgeführt: :count Datensätze bereinigt.',
    'user_anonymized' => 'Benutzerdaten wurden gemäß dem Recht auf Vergessenwerden erfolgreich anonymisiert.',
    'user_deleted' => 'Benutzerdaten wurden dauerhaft gelöscht.',
    'user_not_found' => 'Benutzer im aktuellen Mandantenbereich nicht gefunden.',
    'cli' => [
        'export_desc' => 'Exportieren des personenbezogenen Datenpakets des Benutzers (DSGVO)',
        'purge_desc' => 'Ausführen der Aufbewahrungsrichtlinien-Bereinigung für Mandantendaten',
        'export_written' => 'Personenbezogene Daten exportiert nach: :path',
        'purge_summary' => 'Bereinigte Audit-Logs: :audit, Telemetrie: :telemetry, Sitzungen: :sessions, Benachrichtigungen: :notifications',
    ],
];
