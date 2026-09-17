<?php

declare(strict_types=1);

namespace Framework\Adapter\I18n;

use Framework\Constants\CoreConstant;
use Framework\Contracts\TranslatorInterface;

final class StandardTranslator implements TranslatorInterface
{
    private string $locale = CoreConstant::DEFAULT_LOCALE;
    private array $catalogue = [];

    public function __construct(string $defaultLocale = CoreConstant::DEFAULT_LOCALE, array $initialCatalogue = [])
    {
        $this->locale = $defaultLocale;
        $this->catalogue = $initialCatalogue;
    }

    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        $targetLocale = $locale ?? $this->locale;
        $text = $this->catalogue[$targetLocale][$key] ?? $key;

        foreach ($replace as $placeholder => $value) {
            $text = str_replace(
                [':' . $placeholder, '{' . $placeholder . '}'],
                (string)$value,
                $text
            );
        }

        return $text;
    }

    public function addCatalogue(string $locale, array $translations): void
    {
        $this->catalogue[$locale] = array_merge($this->catalogue[$locale] ?? [], $translations);
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }
}
