<?php

declare(strict_types=1);

return array (
  'modules' => 
  array (
    'webhooks' => 
    array (
      'confirm_delete' => 'Are you sure you want to delete this webhook?',
      'create_webhook' => 'Create Webhook',
      'edit_webhook' => 'Edit Webhook',
      'events' => 'Subscribed Events',
      'is_active' => 'Active Status',
      'name' => 'Webhook Name',
      'secret' => 'Secret Key (HMAC)',
      'stat_active' => 'Active Listeners',
      'stat_inactive' => 'Disabled',
      'stat_total' => 'Configured Webhooks',
      'target_url' => 'Target URL (HTTPS)',
      'test_success' => 'Test webhook payload dispatched successfully.',
      'test_webhook' => 'Send Test Payload',
      'title' => 'Outgoing Webhooks',
    ),
    'webhook_deliveries' => 
    array (
      'delivered_at' => 'Delivered At',
      'duration_ms' => 'Duration (ms)',
      'event' => 'Event',
      'redeliver' => 'Redeliver Payload',
      'request_payload' => 'Request Payload',
      'response_body' => 'Response Body',
      'status_code' => 'Status Code',
      'target_url' => 'Target URL',
      'title' => 'Webhook Deliveries',
    ),
  ),
);
