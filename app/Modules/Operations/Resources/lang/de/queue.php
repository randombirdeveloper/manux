<?php

declare(strict_types=1);

return [
    'heartbeat_failed' => 'Der Heartbeat des Warteschlangen-Workers konnte nicht gespeichert werden.',
    'job_processed' => 'Der Warteschlangenauftrag wurde verarbeitet.',
    'job_sent_to_dlq' => 'Der Auftrag hat die maximalen Versuche überschritten und wurde in die Dead-Letter-Queue verschoben.',
    'job_timed_out' => 'Die Auftragsausführung wurde nach :seconds Sekunden wegen Zeitüberschreitung abgebrochen.',
    'job_type_not_allowed' => 'Dieser Warteschlangenauftragstyp ist nicht zulässig.',
    'memory_limit_exceeded' => 'Der Warteschlangen-Worker wurde gestoppt, da das Speicherlimit erreicht wurde.',
    'purge_failed' => 'Fehlgeschlagene Warteschlangenaufträge konnten nicht bereinigt werden.',
    'record_failed' => 'Fehlgeschlagener Warteschlangenauftrag konnte nicht protokolliert werden.',
    'retry_failed' => 'Wiederholung des Warteschlangenauftrags fehlgeschlagen.',
    'worker_stopped_gracefully' => 'Der Warteschlangen-Worker wurde ordnungsgemäß beendet.',
];
