<?php

declare(strict_types=1);

if (!defined('APP_START_TIME')) {
    define('APP_START_TIME', microtime(true));
}
if (!defined('APP_NAME')) {
    define('APP_NAME', 'Manux Forum');
}

require_once dirname(__DIR__) . '/bootstrap/autoload.php';

use App\Core\Path;
use App\Http\Psr7Request;
use App\Installer\InstallKernel;

$installedFile = Path::storage('framework/installed.json');
$envFile = Path::base('.env');
$isInstalled = file_exists($installedFile) || file_exists($envFile);

if (!$isInstalled || str_starts_with($_SERVER['REQUEST_URI'] ?? '', '/install')) {
    if ($isInstalled) {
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

if (\App\Services\System\HostingTaskRunner::shouldRunOpportunistic()) {
    if (function_exists('session_write_close')) {
        @session_write_close();
    }
    if (function_exists('fastcgi_finish_request')) {
        @fastcgi_finish_request();
    } else {
        @flush();
    }
    \App\Services\System\HostingTaskRunner::runOpportunisticIfNeeded();
}

