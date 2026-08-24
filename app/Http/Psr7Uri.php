<?php

declare(strict_types=1);

namespace App\Http;

use Psr\Http\Message\UriInterface;

class Psr7Uri implements UriInterface
{
    private string $uri;

    public function __construct(string $uri = '/')
    {
        $this->uri = $uri;
    }

    public function getScheme(): string { return parse_url($this->uri, PHP_URL_SCHEME) ?? ''; }
    public function getAuthority(): string { return parse_url($this->uri, PHP_URL_HOST) ?? ''; }
    public function getUserInfo(): string { return ''; }
    public function getHost(): string { return parse_url($this->uri, PHP_URL_HOST) ?? ''; }
    public function getPort(): ?int { return parse_url($this->uri, PHP_URL_PORT); }
    public function getPath(): string { return parse_url($this->uri, PHP_URL_PATH) ?? '/'; }
    public function getQuery(): string { return parse_url($this->uri, PHP_URL_QUERY) ?? ''; }
    public function getFragment(): string { return parse_url($this->uri, PHP_URL_FRAGMENT) ?? ''; }
    public function withScheme(string $scheme): self { return $this; }
    public function withUserInfo(string $user, ?string $password = null): self { return $this; }
    public function withHost(string $host): self { return $this; }
    public function withPort(?int $port): self { return $this; }
    public function withPath(string $path): self { return $this; }
    public function withQuery(string $query): self { return $this; }
    public function withFragment(string $fragment): self { return $this; }
    public function __toString(): string { return $this->uri; }
}

