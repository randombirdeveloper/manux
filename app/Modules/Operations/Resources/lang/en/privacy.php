<?php

declare(strict_types=1);

return [
    'export_success' => 'User personal data exported successfully.',
    'export_failed' => 'Failed to export user personal data.',
    'purge_success' => 'Retention policy executed successfully: :count records purged.',
    'user_anonymized' => 'User data has been successfully anonymized under right-to-be-forgotten policy.',
    'user_deleted' => 'User data has been permanently deleted.',
    'user_not_found' => 'User not found in the current tenant scope.',
    'cli' => [
        'export_desc' => 'Export user personal data package (GDPR)',
        'purge_desc' => 'Execute retention policy cleanup across tenant data',
        'export_written' => 'Personal data exported to: :path',
        'purge_summary' => 'Purged audit logs: :audit, telemetry: :telemetry, sessions: :sessions, notifications: :notifications',
    ],
];
