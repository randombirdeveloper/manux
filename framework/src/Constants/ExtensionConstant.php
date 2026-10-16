<?php

declare(strict_types=1);

namespace Framework\Constants;

final class ExtensionConstant
{
    public const SUPPORTED_CAPABILITIES = [
        'admin_routes', 'ai', 'assets', 'authentication', 'broadcasting', 'cache',
        'components', 'cqrs', 'database', 'events', 'filesystem', 'logging', 'mail',
        'moderation', 'monitoring', 'network', 'payment', 'queue', 'routes', 'search',
        'seo', 'system_settings', 'translations', 'views',
    ];
    public const MANIFEST_FILENAME = 'extension.json';
    public const KEY_ID = 'id';
    public const KEY_TYPE = 'type';
    public const KEY_VERSION = 'version';
    public const KEY_CONTRACT_VERSION = 'contractVersion';
    public const KEY_PROVIDER = 'provider';
    public const KEY_DEPENDENCIES = 'dependencies';
    public const KEY_REQUIRED = 'required';
    public const KEY_OPTIONAL = 'optional';
    public const KEY_AUTOLOAD = 'autoload';
    public const KEY_PSR4 = 'psr-4';
    public const KEY_RESOURCES = 'resources';
    public const KEY_ROUTES = 'routes';
    public const KEY_TRANSLATIONS = 'translations';
    public const KEY_VIEWS = 'views';
    public const KEY_MIGRATIONS = 'migrations';
    public const KEY_ASSETS = 'assets';
    public const KEY_JS = 'js';
    public const KEY_CSS = 'css';
    public const TYPE_MODULE = 'module';
    public const TYPE_PLUGIN = 'plugin';
    public const STATE_ACTIVE = 'active';
    public const STATE_INACTIVE = 'inactive';
    public const INITIAL_REVISION = 1;
}
