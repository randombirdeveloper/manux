<?php

declare(strict_types=1);

use App\Core\Bootstrap\ApplicationBootstrap;

$baseDir = dirname(__DIR__);
$autoloadPath = $baseDir . '/vendor/autoload.php';
if (file_exists($autoloadPath)) {
    require_once $autoloadPath;
}

return ApplicationBootstrap::createHttpApp($baseDir);
