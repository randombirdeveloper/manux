<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array)FileLoader::load('routes.operations.admin_content'),
    (array)FileLoader::load('routes.operations.admin_health'),
    (array)FileLoader::load('routes.operations.admin_localization'),
    (array)FileLoader::load('routes.operations.admin_logs'),
    (array)FileLoader::load('routes.operations.admin_feeds_maintenance'),
    (array)FileLoader::load('routes.operations.admin_system_ops'),
    (array)FileLoader::load('routes.operations.admin_mail_templates'),
    (array)FileLoader::load('routes.operations.admin_messaging'),
    (array)FileLoader::load('routes.operations.admin_plugins'),
    (array)FileLoader::load('routes.operations.admin_backup_and_queue_view'),
    (array)FileLoader::load('routes.operations.admin_queue_action_ops'),
    (array)FileLoader::load('routes.operations.admin_settings')
);
