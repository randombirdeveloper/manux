<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

class Psr7Response implements ResponseInterface
{
    private int $statusCode = 200;
    private string $reasonPhrase = 'OK';
    private array $headers = [];
    private string $content = '';

    public function __construct(int $statusCode = 200, array $headers = [], string $content = '')
    {
        $this->statusCode = $statusCode;
        foreach ($headers as $name => $value) {
            $this->headers[strtolower($name)] = (array)$value;
        }
        $this->content = $content;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }
    public function withStatus(int $code, string $reasonPhrase = ''): self
    {
        $this->statusCode = $code;
        $this->reasonPhrase = $reasonPhrase ?: ($code === 200 ? 'OK' : '');
        return $this;
    }
    public function getReasonPhrase(): string
    {
        return $this->reasonPhrase;
    }
    public function getProtocolVersion(): string
    {
        return '1.1';
    }
    public function withProtocolVersion(string $version): self
    {
        return $this;
    }
    public function getHeaders(): array
    {
        return $this->headers;
    }
    public function hasHeader(string $name): bool
    {
        return isset($this->headers[strtolower($name)]);
    }
    public function getHeader(string $name): array
    {
        return $this->headers[strtolower($name)] ?? [];
    }
    public function getHeaderLine(string $name): string
    {
        return implode(', ', $this->getHeader($name));
    }
    public function withHeader(string $name, $value): self
    {
        $this->headers[strtolower($name)] = (array)$value;
        return $this;
    }
    public function withAddedHeader(string $name, $value): self
    {
        $key = strtolower($name);
        $values = is_array($value) ? $value : [$value];
        if (isset($this->headers[$key])) {
            $this->headers[$key] = array_merge($this->headers[$key], $values);
        } else {
            $this->headers[$key] = $values;
        }
        return $this;
    }
    public function withoutHeader(string $name): self
    {
        unset($this->headers[strtolower($name)]);
        return $this;
    }

    public function getBody(): StreamInterface
    {
        return new class ($this->content) implements StreamInterface {
            private string $content;
            public function __construct(string &$content)
            {
                $this->content = &$content;
            }
            public function __toString(): string
            {
                return $this->content;
            }
            public function close(): void
            {
            }
            public function detach()
            {
                return null;
            }
            public function getSize(): int
            {
                return strlen($this->content);
            }
            public function tell(): int
            {
                return 0;
            }
            public function eof(): bool
            {
                return true;
            }
            public function isSeekable(): bool
            {
                return false;
            }
            public function seek(int $offset, int $whence = SEEK_SET): void
            {
            }
            public function rewind(): void
            {
            }
            public function isWritable(): bool
            {
                return true;
            }
            public function write(string $string): int
            {
                $this->content .= $string;
                return strlen($string);
            }
            public function isReadable(): bool
            {
                return true;
            }
            public function read(int $length): string
            {
                return $this->content;
            }
            public function getContents(): string
            {
                return $this->content;
            }
            public function getMetadata(?string $key = null): mixed
            {
                return null;
            }
        };
    }

    public function withBody(StreamInterface $body): self
    {
        $this->content = (string)$body;
        return $this;
    }

    public function send(): void
    {
        http_response_code($this->statusCode);
        foreach ($this->headers as $name => $values) {
            foreach ($values as $value) {
                header("{$name}: {$value}", false);
            }
        }
        echo $this->content;
    }
}
