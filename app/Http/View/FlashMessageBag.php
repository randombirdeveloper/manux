<?php

declare(strict_types=1);

namespace App\Http\View;

final class FlashMessageBag
{
    public function __construct(
        private readonly array $messages = []
    ) {
    }

    public function get(string $key, ?string $default = null): ?string
    {
        return $this->messages[$key] ?? $default;
    }

    public function has(string $key): bool
    {
        return isset($this->messages[$key]);
    }

    public function all(): array
    {
        return $this->messages;
    }

    public static function fromSessionArray(array $sessionData): self
    {
        $flash = [];
        if (isset($sessionData['_flash']) && is_array($sessionData['_flash'])) {
            $flash = $sessionData['_flash'];
        }
        foreach ($sessionData as $k => $v) {
            if (is_string($k) && str_starts_with($k, 'flash_') && is_string($v)) {
                $flash[substr($k, 6)] = $v;
            } elseif (is_string($k) && in_array($k, ['success', 'error', 'warning', 'info'], true) && is_string($v)) {
                $flash[$k] = $v;
            }
        }
        return new self($flash);
    }
}
