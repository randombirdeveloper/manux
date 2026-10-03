<?php

declare(strict_types=1);

namespace App\Http;

use App\I18n\Translator;
use Psr\Http\Message\ResponseInterface;

final class ProblemDetailsResponder
{
    private ?Translator $translator;

    public function __construct(?Translator $translator = null)
    {
        $this->translator = $translator ?? (function_exists('app') && app()->has(Translator::class) ? app(Translator::class) : null);
    }

    public function respond(
        int $status,
        string $titleKey,
        string $detailKey,
        ?string $instance = null,
        array $errors = [],
        array $extensions = []
    ): ResponseInterface {
        $title = $this->translate($titleKey);
        $detail = $this->translate($detailKey);

        $payload = array_merge([
            'type' => 'https://tools.ietf.org/html/rfc9457',
            'title' => $title,
            'status' => $status,
            'detail' => $detail,
        ], $extensions);

        if ($instance !== null && $instance !== '') {
            $payload['instance'] = $instance;
        }

        if (!empty($errors)) {
            $payload['errors'] = $errors;
        }

        return new Psr7Response(
            $status,
            [
                'Content-Type' => 'application/problem+json',
                'X-Content-Type-Options' => 'nosniff',
            ],
            json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
        );
    }

    private function translate(string $key): string
    {
        if ($this->translator !== null) {
            return $this->translator->trans($key);
        }

        if (function_exists('__')) {
            return __($key);
        }

        return $key;
    }
}
