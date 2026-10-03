<?php

declare(strict_types=1);

return array_merge([
    'App\\Domain\\Entities\\AuditLog' => [
        "table" => 'audit_logs',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => true,
            ],
            'action' => [
                'name' => 'action',
                'type' => 'string',
                'nullable' => false,
            ],
            'entity_type' => [
                'name' => 'entity_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'entity_id' => [
                'name' => 'entity_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'changes_json' => [
                'name' => 'changes_json',
                'type' => 'string',
                'nullable' => false,
            ],
            'ip_address' => [
                'name' => 'ip_address',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\FailedJob' => [
        "table" => 'failed_jobs',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'queue' => [
                'name' => 'queue',
                'type' => 'string',
                'nullable' => false,
            ],
            'payload' => [
                'name' => 'payload',
                'type' => 'text',
                'nullable' => false,
            ],
            'exception' => [
                'name' => 'exception',
                'type' => 'text',
                'nullable' => false,
            ],
            'failed_at' => [
                'name' => 'failed_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\OutboxMessage' => [
        "table" => 'outbox_messages',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'event_id' => [
                'name' => 'event_id',
                'type' => 'string',
                'nullable' => true,
            ],
            'event_name' => [
                'name' => 'event_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'schema_version' => [
                'name' => 'schema_version',
                'type' => 'int',
                'nullable' => false,
            ],
            'payload' => [
                'name' => 'payload',
                'type' => 'string',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
                'nullable' => false,
            ],
            'error' => [
                'name' => 'error',
                'type' => 'string',
                'nullable' => true,
            ],
            'error_class' => [
                'name' => 'error_class',
                'type' => 'string',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'aggregate_type' => [
                'name' => 'aggregate_type',
                'type' => 'string',
                'nullable' => true,
            ],
            'aggregate_id' => [
                'name' => 'aggregate_id',
                'type' => 'string',
                'nullable' => true,
            ],
            'correlation_id' => [
                'name' => 'correlation_id',
                'type' => 'string',
                'nullable' => true,
            ],
            'causation_id' => [
                'name' => 'causation_id',
                'type' => 'string',
                'nullable' => true,
            ],
            'attempts' => [
                'name' => 'attempts',
                'type' => 'int',
                'nullable' => false,
            ],
            'claim_token' => [
                'name' => 'claim_token',
                'type' => 'string',
                'nullable' => true,
            ],
            'lease_expires_at' => [
                'name' => 'lease_expires_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'available_at' => [
                'name' => 'available_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'processed_at' => [
                'name' => 'processed_at',
                'type' => 'string',
                'nullable' => true,
            ],
        ],
    ],
    'App\\Domain\\Entities\\SystemSetting' => [
        "table" => 'system_settings',
        "primary_key" => 'key_name',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'key_name' => [
                'name' => 'key_name',
                'type' => 'string',
                'nullable' => false,
            ],
            'value_text' => [
                'name' => 'value_text',
                'type' => 'text',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\Tenant' => [
        "table" => 'tenants',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'slug' => [
                'name' => 'slug',
                'type' => 'string',
                'nullable' => false,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => true,
            ],
        ],
    ],
    'App\\Domain\\Entities\\TenantMembership' => [
        "table" => 'tenant_memberships',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'role_id' => [
                'name' => 'role_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'datetime',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\Webhook' => [
        "table" => 'webhooks',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'event' => [
                'name' => 'event',
                'type' => 'string',
                'nullable' => false,
            ],
            'target_url' => [
                'name' => 'target_url',
                'type' => 'text',
                'nullable' => false,
            ],
            'secret' => [
                'name' => 'secret',
                'type' => 'string',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
], \App\Core\FileLoader::load('metadata.operations.localization'));
