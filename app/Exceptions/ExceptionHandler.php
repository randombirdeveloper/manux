<?php

declare(strict_types=1);

namespace App\Exceptions;

use App\Http\Psr7Response;
use App\I18n\Translator;
use Throwable;

class ExceptionHandler
{
    private Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? new Translator();
    }

    public function handle(Throwable $exception): Psr7Response
    {
        $statusCode = (int)$exception->getCode();
        if ($statusCode < 400 || $statusCode > 599) {
            $statusCode = 500;
        }

        $problemDetails = [
            'type' => 'https://example.com/errors/' . $statusCode,
            'title' => $statusCode === 404
                ? $this->translator->trans('messages.not_found')
                : $this->translator->trans('messages.server_error'),
            'status' => $statusCode,
            'detail' => $exception->getMessage(),
            'timestamp' => date(DATE_ATOM),
        ];

        return new Psr7Response(
            $statusCode,
            ['Content-Type' => 'application/problem+json'],
            json_encode($problemDetails, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)
        );
    }
}
