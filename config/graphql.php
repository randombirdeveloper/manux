<?php

declare(strict_types=1);

return [
    'enabled' => filter_var($_ENV['GRAPHQL_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
];
