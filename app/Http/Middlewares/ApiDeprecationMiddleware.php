<?php

declare(strict_types=1);

namespace App\Http\Middlewares;

use App\Core\Routing\ApiLifecycleSchedule;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

final class ApiDeprecationMiddleware implements MiddlewareInterface
{
    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $response = $handler->handle($request);
        $uri = $request->getUri()->getPath();

        $version = ApiLifecycleSchedule::extractVersionFromUri($uri);
        if ($version === null) {
            return $response;
        }

        $response = $response->withHeader('X-API-Version', $version);

        if (ApiLifecycleSchedule::isDeprecated($version)) {
            $deprecation = ApiLifecycleSchedule::getDeprecationHeader($version);
            if ($deprecation !== null) {
                $response = $response->withHeader('Deprecation', $deprecation);
            }

            $sunset = ApiLifecycleSchedule::getSunsetHeader($version);
            if ($sunset !== null) {
                $response = $response->withHeader('Sunset', $sunset);
            }

            $successor = ApiLifecycleSchedule::getSuccessorLink($version);
            if ($successor !== null) {
                $response = $response->withHeader('Link', $successor);
            }
        }

        return $response;
    }
}
