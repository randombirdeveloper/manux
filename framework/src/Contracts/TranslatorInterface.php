<?php

declare(strict_types=1);

namespace Framework\Contracts;

interface TranslatorInterface
{
    public function trans(string $key, array $replace = [], ?string $locale = null): string;

    public function getLocale(): string;

    public function setLocale(string $locale): void;
}
