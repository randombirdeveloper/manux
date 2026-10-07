<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class ExtensionScope
{
    private string $key;

    public function __construct(string $key = 'global')
    {
        $this->key = trim($key) !== '' ? trim($key) : 'global';
    }

    public static function global(): self
    {
        return new self('global');
    }

    public static function tenant(string $tenantId): self
    {
        return new self('tenant:' . $tenantId);
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function isGlobal(): bool
    {
        return $this->key === 'global';
    }

    public function isTenant(): bool
    {
        return str_starts_with($this->key, 'tenant:');
    }

    public function getTenantId(): ?string
    {
        if ($this->isTenant()) {
            return substr($this->key, 7);
        }
        return null;
    }

    public function __toString(): string
    {
        return $this->key;
    }
}
