<?php

declare(strict_types=1);

namespace App\Core;

use App\Http\Psr7Request;
use App\Http\Psr7Response;

class App
{
    private Container $container;

    public function __construct(Container $container)
    {
        $this->container = $container;
    }

    public function handle(Psr7Request $request): Psr7Response
    {
        // Framework HTTP routing & pipeline dispatching stub
        $response = new Psr7Response();
        $response->getBody()->write("Enterprise Forum Framework Active");
        return $response;
    }

    public function getContainer(): Container
    {
        return $this->container;
    }
}
