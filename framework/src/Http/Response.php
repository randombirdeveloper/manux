<?php

declare(strict_types=1);

namespace Framework\Http;

use Framework\Constants\HttpStatus;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\StreamInterface;

final class Response implements ResponseInterface
{
    private const DEFAULT_PROTOCOL_VERSION = '1.1';
    private const EMPTY_REASON = '';

    private int $statusCode;
    private string $reasonPhrase;
    private array $headers = [];
    private string $content;

    public function __construct(
        int $statusCode = HttpStatus::OK->value,
        array $headers = [],
        string $content = ''
    ) {
        $this->statusCode = $statusCode;
        $this->reasonPhrase = HttpStatus::tryFrom($statusCode)?->name ?? self::EMPTY_REASON;
        foreach ($headers as $name => $value) {
            $this->headers[strtolower((string)$name)] = (array)$value;
        }
        $this->content = $content;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    public function withStatus(int $code, string $reasonPhrase = ''): self
    {
        $new = clone $this;
        $new->statusCode = $code;
        $new->reasonPhrase = $reasonPhrase !== '' ? $reasonPhrase : (HttpStatus::tryFrom($code)?->name ?? self::EMPTY_REASON);
        return $new;
    }

    public function getReasonPhrase(): string
    {
        return $this->reasonPhrase;
    }

    public function getProtocolVersion(): string
    {
        return self::DEFAULT_PROTOCOL_VERSION;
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

    public function withHeader(string $name, mixed $value): self
    {
        $new = clone $this;
        $new->headers[strtolower($name)] = (array)$value;
        return $new;
    }

    public function withAddedHeader(string $name, mixed $value): self
    {
        $new = clone $this;
        $key = strtolower($name);
        $values = is_array($value) ? $value : [$value];
        if (isset($new->headers[$key])) {
            $new->headers[$key] = array_merge($new->headers[$key], $values);
        } else {
            $new->headers[$key] = $values;
        }
        return $new;
    }

    public function withoutHeader(string $name): self
    {
        $new = clone $this;
        unset($new->headers[strtolower($name)]);
        return $new;
    }

    public function getBody(): StreamInterface
    {
        return new class($this->content) implements StreamInterface {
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
        $new = clone $this;
        $new->content = (string)$body;
        return $new;
    }
}
