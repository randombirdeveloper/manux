<?php

declare(strict_types=1);

return [
    'internal_error' => 'Ein unerwarteter interner Serverfehler ist aufgetreten',
    'fatal_error' => 'Ein kritischer Systemfehler ist aufgetreten',
    'database_locked' => 'Zeitüberschreitung der Datenbankoperation aufgrund hoher Nebenläufigkeit',
    'unauthorized' => 'Authentifizierung ist erforderlich, um auf diese Ressource zuzugreifen',
    'forbidden' => 'Sie haben keine Berechtigung, diese Aktion auszuführen',
    'not_found' => 'Die angeforderte Ressource konnte nicht gefunden werden',
    'missing_primary_key' => 'Entität ohne Primärschlüssel kann nicht aktualisiert werden',
    'optimistic_lock_conflict' => 'Optimistischer Sperrkonflikt: Die Entität wurde von einer anderen Transaktion geändert',
];
