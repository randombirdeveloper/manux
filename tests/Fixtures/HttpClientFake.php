<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;

final class HttpClientFake implements HttpClientInterface
{
    public array $requests = [];
    private array $responses;

    public function __construct(HttpResponse|array $responses)
    {
        $this->responses = $responses instanceof HttpResponse ? [$responses] : array_values($responses);
    }

    public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse
    {
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'headers' => $headers,
            'body' => $body,
            'timeout' => $timeoutSeconds,
        ];

        $response = array_shift($this->responses);
        return $response instanceof HttpResponse ? $response : new HttpResponse(500, '');
    }
}
