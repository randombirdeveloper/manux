<?php

declare(strict_types=1);

define('APP_START_TIME', microtime(true));
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Manux Forum');
}

require_once __DIR__ . '/../vendor/autoload.php';

use App\Http\Psr7Request;
use App\Installer\InstallKernel;

$installedFile = __DIR__ . '/../storage/framework/installed.json';
$envFile = __DIR__ . '/../.env';
$isInstalled = file_exists($installedFile) || (file_exists($envFile) && !str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/install'));

if (!$isInstalled || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/install')) {
    if (file_exists($installedFile)) {
        header('Location: /');
        exit;
    }
    $kernel = new InstallKernel();
    $request = Psr7Request::fromGlobals();
    $response = $kernel->handle($request);
    $response->send();
    exit;
}

static $app = null;
$app ??= \App\Core\FileLoader::load('bootstrap.app');
$request = Psr7Request::fromGlobals();
$response = $app->handle($request);
$response->send();
