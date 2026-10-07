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

    public function getScheme(): string
    {
        $val = parse_url($this->uri, PHP_URL_SCHEME);
        return is_string($val) ? $val : '';
    }
    public function getAuthority(): string
    {
        $val = parse_url($this->uri, PHP_URL_HOST);
        return is_string($val) ? $val : '';
    }
    public function getUserInfo(): string
    {
        return '';
    }
    public function getHost(): string
    {
        $val = parse_url($this->uri, PHP_URL_HOST);
        return is_string($val) ? $val : '';
    }
    public function getPort(): ?int
    {
        $val = parse_url($this->uri, PHP_URL_PORT);
        return is_int($val) ? $val : null;
    }
    public function getPath(): string
    {
        $val = parse_url($this->uri, PHP_URL_PATH);
        return is_string($val) ? $val : '/';
    }
    public function getQuery(): string
    {
        $val = parse_url($this->uri, PHP_URL_QUERY);
        return is_string($val) ? $val : '';
    }
    public function getFragment(): string
    {
        $val = parse_url($this->uri, PHP_URL_FRAGMENT);
        return is_string($val) ? $val : '';
    }
    public function withScheme(string $scheme): self
    {
        return $this;
    }
    public function withUserInfo(string $user, ?string $password = null): self
    {
        return $this;
    }
    public function withHost(string $host): self
    {
        return $this;
    }
    public function withPort(?int $port): self
    {
        return $this;
    }
    public function withPath(string $path): self
    {
        return $this;
    }
    public function withQuery(string $query): self
    {
        return $this;
    }
    public function withFragment(string $fragment): self
    {
        return $this;
    }
    public function __toString(): string
    {
        return $this->uri;
    }
}
