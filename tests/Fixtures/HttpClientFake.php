<?php

declare(strict_types=1);

namespace Tests\Fixtures;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;

final class HttpClientFake implements HttpClientInterface
{
    public array $requests = [];
    private array $responses;
    private ?HttpResponse $defaultResponse = null;

    public function __construct(HttpResponse|array $responses = [])
    {
        $this->responses = $responses instanceof HttpResponse ? [$responses] : array_values($responses);
    }

    public function queueResponse(int $statusCode = 200, string $body = '', array $headers = []): self
    {
        $this->responses[] = new HttpResponse($statusCode, $body, $headers);
        return $this;
    }

    public function queueCallback(callable $callback): self
    {
        $this->responses[] = $callback;
        return $this;
    }

    public function setDefaultResponse(int $statusCode = 200, string $body = '', array $headers = []): self
    {
        $this->defaultResponse = new HttpResponse($statusCode, $body, $headers);
        return $this;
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
        if (is_callable($response)) {
            return $response($method, $url, $headers, $body);
        }
        if ($response instanceof HttpResponse) {
            return $response;
        }
        if ($this->defaultResponse !== null) {
            return $this->defaultResponse;
        }

        return new HttpResponse(500, '');
    }

    public function lastRequest(): ?array
    {
        return $this->requests[count($this->requests) - 1] ?? null;
    }
}
