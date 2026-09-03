<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Application\Contracts\HttpClientInterface;
use App\Application\Data\HttpResponse;
use RuntimeException;

final class FakeHttpClient implements HttpClientInterface
{
    public array $requests = [];
    private array $responses = [];

    private ?HttpResponse $defaultResponse = null;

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

        if ($this->responses !== []) {
            $next = array_shift($this->responses);
            if (is_callable($next)) {
                return $next($method, $url, $headers, $body);
            }
            return $next;
        }

        if ($this->defaultResponse !== null) {
            return $this->defaultResponse;
        }

        return new HttpResponse(200, '{}');
    }

    public function lastRequest(): ?array
    {
        return $this->requests[count($this->requests) - 1] ?? null;
    }
}
