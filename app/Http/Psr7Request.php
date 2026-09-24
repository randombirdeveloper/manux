<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Message\UriInterface;
use Psr\Http\Message\StreamInterface;

class Psr7Request implements ServerRequestInterface
{
    private string $method = 'GET';
    private string $uri = '/';
    private array $headers = [];
    private array $queryParams = [];
    private array $parsedBody = [];
    private array $serverParams = [];
    private array $uploadedFiles = [];
    private ?array $cookieParams = null;
    private string $rawBody = '';

    public function __construct(string $method = 'GET', string $uri = '/', array $headers = [], string $rawBody = '')
    {
        $this->method = $method;
        $this->uri = $uri;
        foreach ($headers as $k => $v) {
            $this->headers[strtolower((string)$k)] = (array)$v;
        }
        $this->rawBody = $rawBody;

        if ($rawBody !== '') {
            $decodedBody = json_decode($rawBody, true);
            if (is_array($decodedBody)) {
                $this->parsedBody = $decodedBody;
            } else {
                parse_str($rawBody, $this->parsedBody);
            }
        }

        if (($pos = strpos($uri, '?')) !== false) {
            $queryString = substr($uri, $pos + 1);
            parse_str($queryString, $this->queryParams);
        }
    }

    public static function fromGlobals(): self
    {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $headers = [];
        if (function_exists('getallheaders')) {
            $headers = getallheaders() ?: [];
        } else {
            foreach ($_SERVER as $key => $value) {
                if (str_starts_with($key, 'HTTP_')) {
                    $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                    $headers[$name] = $value;
                }
            }
        }
        $rawBody = (string)file_get_contents('php://input');
        $instance = new self($method, $uri, $headers, $rawBody);
        $instance->queryParams = $_GET;
        $decodedJson = json_decode($rawBody, true);
        $instance->parsedBody = !empty($_POST) ? $_POST : (is_array($decodedJson) ? $decodedJson : []);
        $instance->serverParams = $_SERVER;
        $instance->uploadedFiles = self::normalizeUploadedFiles($_FILES);
        return $instance;
    }

    public function getProtocolVersion(): string { return '1.1'; }
    public function withProtocolVersion(string $version): self { return $this; }
    public function getHeaders(): array { return $this->headers; }
    public function hasHeader(string $name): bool { return isset($this->headers[strtolower($name)]); }
    public function getHeader(string $name): array { return $this->headers[strtolower($name)] ?? []; }
    public function getHeaderLine(string $name): string { return implode(', ', $this->getHeader($name)); }
    public function withHeader(string $name, $value): self { $this->headers[strtolower($name)] = (array)$value; return $this; }
    public function withAddedHeader(string $name, $value): self { return $this; }
    public function withoutHeader(string $name): self { unset($this->headers[strtolower($name)]); return $this; }
    public function getBody(): StreamInterface
    {
        return new class($this->rawBody) implements StreamInterface {
            private string $contents;
            public function __construct(string $contents) { $this->contents = $contents; }
            public function __toString(): string { return $this->contents; }
            public function close(): void {}
            public function detach() { return null; }
            public function getSize(): int { return strlen($this->contents); }
            public function tell(): int { return 0; }
            public function eof(): bool { return true; }
            public function isSeekable(): bool { return false; }
            public function seek(int $offset, int $whence = SEEK_SET): void {}
            public function rewind(): void {}
            public function isWritable(): bool { return false; }
            public function write(string $string): int { return 0; }
            public function isReadable(): bool { return true; }
            public function read(int $length): string { return $this->contents; }
            public function getContents(): string { return $this->contents; }
            public function getMetadata(?string $key = null): mixed { return null; }
        };
    }
    public function withBody(StreamInterface $body): self { return $this; }
    public function getRequestTarget(): string { return '/'; }
    public function withRequestTarget(string $requestTarget): self { return $this; }
    public function getMethod(): string { return $this->method; }
    public function withMethod(string $method): self { $this->method = $method; return $this; }
    public function getUri(): UriInterface { return new Psr7Uri($this->uri); }
    public function withUri(UriInterface $uri, bool $preserveHost = false): self { return $this; }
    public function getServerParams(): array { return $this->serverParams; }
    public function withServerParams(array $serverParams): self { $new = clone $this; $new->serverParams = $serverParams; return $new; }
    public function getCookieParams(): array { return $this->cookieParams !== null ? $this->cookieParams : $_COOKIE; }
    public function withCookieParams(array $cookies): self { $new = clone $this; $new->cookieParams = $cookies; return $new; }
    public function getQueryParams(): array { return $this->queryParams; }
    public function withQueryParams(array $query): self { $this->queryParams = $query; return $this; }
    public function getUploadedFiles(): array { return $this->uploadedFiles; }
    public function withUploadedFiles(array $uploadedFiles): self { $new = clone $this; $new->uploadedFiles = $uploadedFiles; return $new; }
    public function getParsedBody(): mixed { return $this->parsedBody; }
    public function withParsedBody($data): self { $this->parsedBody = (array)$data; return $this; }
    private array $attributes = [];

    public function getAttributes(): array { return $this->attributes; }
    public function getAttribute(string $name, $default = null): mixed { return $this->attributes[$name] ?? $default; }
    public function withAttribute(string $name, $value): self { $new = clone $this; $new->attributes[$name] = $value; return $new; }
    public function withoutAttribute(string $name): self { $new = clone $this; unset($new->attributes[$name]); return $new; }

    private static function normalizeUploadedFiles(array $files): array
    {
        $normalized = [];
        foreach ($files as $key => $file) {
            if (!is_array($file) || !array_key_exists('tmp_name', $file)) {
                continue;
            }
            $normalized[$key] = self::normalizeUploadedFile($file);
        }
        return $normalized;
    }

    private static function normalizeUploadedFile(array $file): Psr7UploadedFile|array
    {
        if (!is_array($file['tmp_name'])) {
            return new Psr7UploadedFile(
                (string)$file['tmp_name'],
                isset($file['size']) ? (int)$file['size'] : null,
                isset($file['error']) ? (int)$file['error'] : UPLOAD_ERR_NO_FILE,
                isset($file['name']) ? (string)$file['name'] : null,
                isset($file['type']) ? (string)$file['type'] : null
            );
        }

        $normalized = [];
        foreach (array_keys($file['tmp_name']) as $key) {
            $normalized[$key] = self::normalizeUploadedFile([
                'tmp_name' => $file['tmp_name'][$key],
                'size' => $file['size'][$key] ?? null,
                'error' => $file['error'][$key] ?? UPLOAD_ERR_NO_FILE,
                'name' => $file['name'][$key] ?? null,
                'type' => $file['type'][$key] ?? null,
            ]);
        }
        return $normalized;
    }
}
