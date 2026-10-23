<?php

declare(strict_types=1);

use App\Core\Bootstrap\NativeAutoloader;
use App\Core\FileLoader;
use App\Core\Path;

$baseDir = dirname(__DIR__);

if (!class_exists(Path::class, false)) {
    require_once $baseDir . '/app/Core/Path.php';
}
Path::setBasePath($baseDir);

if (!class_exists(FileLoader::class, false)) {
    require_once Path::app('Core/FileLoader.php');
}

if (!class_exists(NativeAutoloader::class, false)) {
    FileLoader::requireOnce(Path::app('Core/Bootstrap/NativeAutoloader.php'));
}

NativeAutoloader::register($baseDir);
