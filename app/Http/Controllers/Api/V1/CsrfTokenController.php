<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Middlewares\CsrfMiddleware;
use App\Http\Psr7Response;
use Psr\Http\Message\ServerRequestInterface;

final class CsrfTokenController extends ApiController
{
    public function getToken(ServerRequestInterface $request): Psr7Response
    {
        $token = CsrfMiddleware::getToken();
        return $this->jsonResponse([
            'token' => $token,
            'csrf_token' => $token,
        ]);
    }
}
