<?php

declare(strict_types=1);

use App\Core\FileLoader;

return array_merge(
    (array) FileLoader::load('routes.operations.admin_backup_and_queue_view'),
    (array) FileLoader::load('routes.operations.admin_queue_action_ops')
);
