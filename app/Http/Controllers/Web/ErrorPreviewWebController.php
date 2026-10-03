<?php

declare(strict_types=1);

namespace App\Http\Controllers\Web;

use App\Exceptions\ExceptionHandler;
use App\Exceptions\ForbiddenException;
use App\Exceptions\NotFoundException;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use RuntimeException;

final class ErrorPreviewWebController
{
    private readonly ?ExceptionHandler $exceptionHandler;

    public function __construct(
        ?ExceptionHandler $exceptionHandler = null
    ) {
        $this->exceptionHandler = $exceptionHandler ?? (function_exists('app') && app()->has(ExceptionHandler::class) ? app(ExceptionHandler::class) : null);
    }

    public function show500(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        if (isset($queryParams['direct']) && $queryParams['direct'] === '1') {
            $handler = $this->exceptionHandler;
            if ($handler !== null) {
                $exception = new RuntimeException((string)__('errors.internal_error'));
                return $handler->handle($exception, $request);
            }
        }

        throw new RuntimeException((string)__('errors.internal_error'));
    }

    public function show404(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        if (isset($queryParams['direct']) && $queryParams['direct'] === '1') {
            $handler = $this->exceptionHandler;
            if ($handler !== null) {
                $exception = new NotFoundException((string)__('errors.not_found'));
                return $handler->handle($exception, $request);
            }
        }

        throw new NotFoundException((string)__('errors.not_found'));
    }

    public function show403(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        if (isset($queryParams['direct']) && $queryParams['direct'] === '1') {
            $handler = $this->exceptionHandler;
            if ($handler !== null) {
                $exception = new ForbiddenException((string)__('errors.forbidden'));
                return $handler->handle($exception, $request);
            }
        }

        throw new ForbiddenException((string)__('errors.forbidden'));
    }
}
