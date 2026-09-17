<?php

declare(strict_types=1);

namespace Framework\Adapter\Http;

use Framework\Constants\CoreConstant;
use Framework\Constants\HttpStatus;
use Framework\Contracts\ErrorHandlerInterface;
use Framework\Http\Response;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

final class DefaultErrorHandler implements ErrorHandlerInterface
{
    private bool $debug;

    public function __construct(bool $debug = false)
    {
        $this->debug = $debug;
    }

    public function handle(Throwable $e, ?ServerRequestInterface $request = null): ResponseInterface
    {
        $payload = [
            'status' => 'error',
            'code' => HttpStatus::INTERNAL_SERVER_ERROR->value,
            'message' => $this->debug ? $e->getMessage() : 'Internal Server Error',
        ];

        return new Response(
            HttpStatus::INTERNAL_SERVER_ERROR->value,
            [CoreConstant::HEADER_CONTENT_TYPE => CoreConstant::CONTENT_TYPE_JSON],
            (string)json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
        );
    }
}
