<?php

declare(strict_types=1);

namespace App\View\Components;

final readonly class SafeAttributeBag
{
    private const ALLOWED_ATTRIBUTES = [
        'id', 'class', 'role', 'tabindex', 'style', 'type', 'name', 'value',
        'placeholder', 'title', 'href', 'target', 'rel', 'src', 'alt',
        'width', 'height', 'loading', 'decoding', 'fetchpriority', 'rows',
        'cols', 'min', 'max', 'step', 'maxlength', 'autocomplete', 'autofocus',
        'required', 'disabled', 'readonly', 'checked', 'selected', 'multiple',
        'for', 'action', 'method', 'enctype', 'novalidate', 'hx-get', 'hx-post',
        'hx-put', 'hx-delete', 'hx-patch', 'hx-target', 'hx-swap', 'hx-trigger',
        'hx-indicator', 'hx-push-url', 'hx-select', 'hx-vals', 'hx-include',
        'hx-headers', 'hx-boost', 'hx-preserve', 'hx-preload', 'hx-morph-skip',
        'hx-morph-skip-children'
    ];

    private const ALLOWED_HTMX_PATTERN = '/^hx-(?:boost|target|swap|indicator|push-url|select|include|headers|sync):inherited$|^hx-status:[0-9x]{3}$/';

    public function __construct(
        private array $attributes = []
    ) {
    }

    public static function fromArray(array $attributes): self
    {
        return new self($attributes);
    }

    public function get(string $name, mixed $default = null): mixed
    {
        return $this->attributes[$name] ?? $default;
    }

    public function has(string $name): bool
    {
        return isset($this->attributes[$name]);
    }

    public function with(string $name, string|int|float|bool|null $value): self
    {
        $copy = $this->attributes;
        $copy[$name] = $value;
        return new self($copy);
    }

    public function without(string $name): self
    {
        $copy = $this->attributes;
        unset($copy[$name]);
        return new self($copy);
    }

    public function render(): string
    {
        if (empty($this->attributes)) {
            return '';
        }

        $rendered = [];
        foreach ($this->attributes as $key => $value) {
            $normalizedKey = strtolower(trim((string)$key));
            if (!$this->isAllowedAttribute($normalizedKey)) {
                continue;
            }

            if ($value === true) {
                $rendered[] = htmlspecialchars($normalizedKey, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
                continue;
            }

            if ($value === false || $value === null) {
                continue;
            }

            $escapedValue = htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $escapedKey = htmlspecialchars($normalizedKey, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $rendered[] = "{$escapedKey}=\"{$escapedValue}\"";
        }

        return empty($rendered) ? '' : ' ' . implode(' ', $rendered);
    }

    public function __toString(): string
    {
        return $this->render();
    }

    public function toArray(): array
    {
        return $this->attributes;
    }

    private function isAllowedAttribute(string $key): bool
    {
        if (in_array($key, self::ALLOWED_ATTRIBUTES, true)) {
            return true;
        }

        if (str_starts_with($key, 'hx-')) {
            return (bool)preg_match(self::ALLOWED_HTMX_PATTERN, $key);
        }

        if (str_starts_with($key, 'data-') || str_starts_with($key, 'aria-')) {
            return (bool)preg_match('/^(data|aria)-[a-z0-9_-]+$/', $key);
        }

        return false;
    }
}
