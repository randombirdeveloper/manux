<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Controllers\Web\AuthWebController;

class AuthController extends AuthWebController
{
    public function loginForm(\App\Http\Psr7Request $request): \App\Http\Psr7Response
    {
        return $this->showLogin($request);
    }
}
