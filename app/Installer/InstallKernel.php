<?php

declare(strict_types=1);

namespace App\Installer;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Installer\Controllers\InstallController;

final class InstallKernel
{
    private InstallController $controller;

    public function __construct(?InstallController $controller = null)
    {
        $this->controller = $controller ?? new InstallController();
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        return $this->controller->handle($request);
    }
}
