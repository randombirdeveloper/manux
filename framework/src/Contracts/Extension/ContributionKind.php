<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

enum ContributionKind: string
{
    case ROUTE = 'route';
    case MIDDLEWARE = 'middleware';
    case VIEW = 'view';
    case TRANSLATION = 'translation';
    case ASSET = 'asset';
    case COMMAND = 'command';
    case EVENT = 'event';
    case SCHEDULE = 'schedule';
    case PERMISSION = 'permission';
    case MENU = 'menu';
    case SLOT = 'slot';
    case SEO = 'seo';
    case SITEMAP = 'sitemap';
    case HEALTH_CHECK = 'health_check';
    case CONFIG_SCHEMA = 'config_schema';
    case JOB = 'job';
}
