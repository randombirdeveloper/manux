<?php

declare(strict_types=1);

namespace App\Core;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;

class App
{
    private Container $container;
    private Translator $translator;

    public function __construct(Container $container, ?Translator $translator = null)
    {
        $this->container = $container;
        $this->translator = $translator ?? new Translator();
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        $response = new Psr7Response();
        $message = $this->translator->trans('messages.framework_active');
        $response->getBody()->write($message);
        return $response;
    }

    public function getContainer(): Container
    {
        return $this->container;
    }

    public function getTranslator(): Translator
    {
        return $this->translator;
    }
}
