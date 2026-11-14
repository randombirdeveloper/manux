<?php

declare(strict_types=1);

namespace App\Http\Headers;

use App\Domain\Enums\HtmxHeader;
use App\Domain\Enums\HttpHeader;
use Psr\Http\Message\ResponseInterface;

final class VaryHeader
{
    public static function merge(ResponseInterface $response, HttpHeader|HtmxHeader ...$names): ResponseInterface
    {
        $tokens = self::tokens($response->getHeaderLine(HttpHeader::Vary->value));
        if (in_array('*', $tokens, true)) {
            return $response;
        }

        $known = array_map('strtolower', $tokens);
        foreach ($names as $name) {
            $lowered = strtolower($name->value);
            if (!in_array($lowered, $known, true)) {
                $tokens[] = $name->value;
                $known[] = $lowered;
            }
        }

        return $response->withHeader(HttpHeader::Vary->value, implode(', ', $tokens));
    }

    private static function tokens(string $line): array
    {
        return array_values(array_filter(
            array_map('trim', explode(',', $line)),
            static fn (string $token): bool => $token !== ''
        ));
    }
}

