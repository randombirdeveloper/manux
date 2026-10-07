<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

final class TranslationContribution
{
    private string $owner;
    private string $locale;
    private string $domain;
    private string $path;
    private array $translations;

    public function __construct(
        string $owner,
        string $locale,
        string $domain,
        string $path = '',
        array $translations = []
    ) {
        $this->owner = $owner;
        $this->locale = strtolower(trim($locale));
        $this->domain = trim($domain);
        $this->path = $path;
        $this->translations = $translations;
    }

    public function getOwner(): string
    {
        return $this->owner;
    }

    public function withOwner(string $owner): self
    {
        $clone = clone $this;
        $clone->owner = $owner;
        return $clone;
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function getDomain(): string
    {
        return $this->domain;
    }

    public function getNamespace(): string
    {
        return $this->domain;
    }

    public function getPath(): string
    {
        return $this->path;
    }

    public function getTranslations(): array
    {
        return $this->translations;
    }

    public function toArray(): array
    {
        return [
            'owner' => $this->owner,
            'locale' => $this->locale,
            'domain' => $this->domain,
            'path' => $this->path,
            'translations' => $this->translations,
        ];
    }
}
