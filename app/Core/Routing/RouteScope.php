<?php

declare(strict_types=1);

namespace App\Core\Routing;

enum RouteScope: string
{
    case WEB = 'web';
    case API = 'api';
}
