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
        $loginTitle = $this->translator->trans('messages.login');
        $submitLabel = $this->translator->trans('messages.submit');
        $loginAction = htmlspecialchars(function_exists('route') ? route('login') : (function_exists('site_url') ? site_url('/login') : '/login'));
        $html = "<h2>{$loginTitle}</h2><form method='POST' action='{$loginAction}'><input name='email'/><input type='password' name='password'/><button>{$submitLabel}</button></form>";
        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }
}

