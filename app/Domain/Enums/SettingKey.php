<?php

declare(strict_types=1);

namespace App\Domain\Enums;

enum SettingKey: string
{
    case SITE_NAME = 'site.name';
    case SITE_DESCRIPTION = 'site.description';
    case SITE_LOGO_URL = 'site.logo_url';
    case SITE_FAVICON_URL = 'site.favicon_url';
    case DEFAULT_LOCALE = 'site.default_locale';
    case DEFAULT_THEME = 'site.default_theme';
    case DEFAULT_ROLE_ID = 'auth.default_role_id';
    case DEFAULT_GUEST_ROLE_ID = 'auth.default_guest_role_id';
    case REGISTRATION_ENABLED = 'auth.registration_enabled';
    case TWO_FACTOR_REQUIRED = 'auth.two_factor_required';
    case PAGINATION_PER_PAGE = 'forum.pagination_per_page';
    case UPLOAD_MAX_FILE_SIZE = 'media.upload_max_file_size';
    case ALLOWED_UPLOAD_EXTENSIONS = 'media.allowed_extensions';
    case MAINTENANCE_MODE = 'system.maintenance_mode';
    case TELEMETRY_ENABLED = 'system.telemetry_enabled';
    case ADMIN_ROUTE_PREFIX = 'admin_route_prefix';
    case SPA_NAVIGATION_ADMIN_ENABLED = 'spa_navigation_admin_enabled';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
