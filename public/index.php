<?php

declare(strict_types=1);

define('APP_START_TIME', microtime(true));
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Manux Forum');
}

require_once __DIR__ . '/../vendor/autoload.php';

use App\Core\App;
use App\Http\Psr7Request;

$app = \App\Core\FileLoader::requireOnce('bootstrap.app');

$request = Psr7Request::fromGlobals();
$response = $app->handle($request);

$response->send();
