<?php

declare(strict_types=1);

return [
    'enabled' => filter_var($_ENV['FEATURE_GRAPHQL_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
    'max_depth' => 12,
    'max_complexity' => 100,
    'introspection' => filter_var($_ENV['GRAPHQL_INTROSPECTION'] ?? false, FILTER_VALIDATE_BOOL),
];
