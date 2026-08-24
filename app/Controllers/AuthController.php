<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class AuthController
{
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function loginForm(Psr7Request $request): Psr7Response
    {
        $html = "<h2>Login</h2><form method='POST' action='/login'><input name='email'/><input type='password' name='password'/><button>Submit</button></form>";
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}

