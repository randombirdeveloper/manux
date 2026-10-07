<?php

declare(strict_types=1);

namespace App\View\Components;

use App\I18n\Translator;
use Stringable;

final readonly class TranslatableText implements Stringable
{
    public function __construct(
        private string $key,
        private array $parameters = [],
        private ?string $default = null
    ) {
    }

    public static function make(string $key, array $parameters = [], ?string $default = null): self
    {
        return new self($key, $parameters, $default);
    }

    public static function from(string|self $text, array $parameters = []): self
    {
        if ($text instanceof self) {
            return $text;
        }

        return new self($text, $parameters);
    }

    public function getKey(): string
    {
        return $this->key;
    }

    public function getParameters(): array
    {
        return $this->parameters;
    }

    public function getDefault(): ?string
    {
        return $this->default;
    }

    public function resolve(?Translator $translator = null, ?string $locale = null): string
    {
        if (function_exists('__')) {
            $translated = (string)__($this->key, $this->parameters, $locale);
            if ($translated !== $this->key) {
                return $translated;
            }
        }

        if ($translator !== null) {
            $translated = $translator->trans($this->key, $this->parameters, $locale);
            if ($translated !== $this->key) {
                return $translated;
            }
        }

        return $this->default ?? $this->key;
    }

    public function __toString(): string
    {
        return $this->resolve();
    }
}
