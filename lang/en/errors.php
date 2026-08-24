<?php

declare(strict_types=1);

return [
    'internal_error' => 'An unexpected internal server error occurred',
    'fatal_error' => 'A fatal system error was encountered',
    'database_locked' => 'Database operation timed out due to high concurrency lock',
    'unauthorized' => 'Authentication is required to access this resource',
    'forbidden' => 'You do not have permission to perform this operation',
    'not_found' => 'The requested resource could not be found',
    'missing_primary_key' => 'Cannot update entity without primary key',
    'optimistic_lock_conflict' => 'Optimistic locking conflict: Entity was modified by another transaction',
];
