<?php

declare(strict_types=1);

use App\Core\Bootstrap\ApplicationBootstrap;

$baseDir = dirname(__DIR__);
require_once $baseDir . '/bootstrap/autoload.php';

return ApplicationBootstrap::createHttpApp($baseDir);
