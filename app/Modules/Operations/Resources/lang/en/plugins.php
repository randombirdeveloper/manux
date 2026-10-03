<?php

declare(strict_types=1);

return [
    'capability_database' => 'Database Access & Migrations',
    'capability_network' => 'External Network & API Requests',
    'capability_filesystem' => 'Filesystem & Media Storage',
    'capability_queue' => 'Background Queue Processing',
    'capability_admin_routes' => 'Admin Panel & System Routes',
    'capability_system_settings' => 'System Settings Mutation',
    'capability_payment' => 'Payment & Billing Operations',
    'capability_ai' => 'AI & Machine Learning Services',
    'error_capability_missing' => "Plugin ':plugin' does not declare required capability ':capability'.",
    'capabilities_label' => 'Capabilities',
    'trust_status' => 'Trust Status',
    'verified' => 'Verified Signature',
    'unverified' => 'Custom / Unverified',
];
