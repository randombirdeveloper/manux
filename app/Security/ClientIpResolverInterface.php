<?php

declare(strict_types=1);

namespace App\Security;

use Psr\Http\Message\ServerRequestInterface;

interface ClientIpResolverInterface
{
    public function resolve(ServerRequestInterface $request): string;
}
