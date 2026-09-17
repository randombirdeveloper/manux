<?php

declare(strict_types=1);

namespace Framework\Constants;

final class CoreConstant
{
    public const DEFAULT_ENVIRONMENT = 'production';
    public const DEFAULT_LOCALE = 'en';
    public const EMPTY_STRING = '';
    public const PATH_SEPARATOR = '/';
    public const DEFAULT_PRIORITY = 100;
    public const HEALTH_OK_PAYLOAD = '{"status":"ok"}';
    public const CONTENT_TYPE_JSON = 'application/json';
    public const HEADER_CONTENT_TYPE = 'Content-Type';
    public const ROUTE_ROOT = '/';
    public const ROUTE_HEALTH = '/framework/health';
}
