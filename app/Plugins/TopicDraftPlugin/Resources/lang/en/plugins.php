<?php

declare(strict_types=1);

return array (
  'topic_draft' => 
  array (
    'admin_subtitle' => 'Configure auto-save frequency and storage backend.',
    'admin_title' => 'Topic Draft System Settings',
    'author' => 'Productivity Lab',
    'autosave_interval' => 'Auto-Save Interval (Seconds)',
    'autosave_interval_help' => 'Interval in seconds between background draft saves.',
    'deleted_success' => 'Draft discarded.',
    'description' => 'Automatically saves in-progress topic and reply drafts to LocalStorage or Database.',
    'name' => 'Auto-Save Topic Drafts',
    'saved_success' => 'Draft saved successfully.',
    'storage_configuration' => 'Storage Driver & Auto-Save Interval',
    'storage_database' => 'Database Storage (Syncs Across Devices)',
    'storage_driver' => 'Draft Storage Backend',
    'storage_driver_help' => 'Choose between server-side Database persistence or client-side LocalStorage.',
    'storage_local_storage' => 'LocalStorage (Client Browser Only)',
  ),
);
