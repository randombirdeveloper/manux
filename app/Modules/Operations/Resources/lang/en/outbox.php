<?php

declare(strict_types=1);

return [
    'status' => [
        'pending' => 'Pending',
        'processed' => 'Processed',
        'failed' => 'Failed',
        'processing' => 'Processing',
        'dead_letter' => 'Quarantine (Dead Letter)',
    ],
    'cli' => [
        'work_desc' => 'Processes pending events from the outbox queue.',
        'starting' => 'Starting outbox processor...',
        'processing_event' => 'Processing event: :event (:id)',
        'processed_count' => 'Processed events count: :count',
        'no_events' => 'No pending events found to process.',
        'failed_event' => 'Failed to process event: :id - Error: :error',
        'dead_letter_event' => 'Event quarantined: :id',
        'lease_renewed' => 'Lease renewed: :id',
    ],
    'errors' => [
        'invalid_payload' => 'Invalid event payload format.',
        'unregistered_event' => 'Unregistered event type: :type',
        'lease_expired' => 'Event processing lease expired or token invalid.',
        'schema_version_mismatch' => 'Schema version mismatch.',
    ],
];
