<?php

declare(strict_types=1);

return array (
  'modules' => 
  array (
    'mail_test' => 
    array (
      'driver' => 'Driver',
      'encryption' => 'Encryption',
      'from_address' => 'From Address',
      'host' => 'Host',
      'port' => 'Port',
      'preview_body' => 'This is an automated test email confirming SMTP configuration.',
      'preview_subject' => 'Forum SMTP Test',
      'recipient' => 'Recipient',
      'send_test' => 'Send Test Email',
      'smtp_config' => 'SMTP Configuration',
      'subject' => 'Subject',
      'test_failed' => 'Failed to send test email.',
      'test_success' => 'Test email sent successfully.',
      'title' => 'Mail & SMTP Diagnostics',
    ),
  ),
);
