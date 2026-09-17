<?php

declare(strict_types=1);

namespace App\Core\Routing\Contracts;

interface RouteLocalizationPolicyInterface
{
    public function isLegacyUrl(): bool;

    public function getUrlMode(): string;

    public function getUrlFixedLocale(): string;

    public function getUrlPrefixMode(): string;

    public function getUrlDefaultLocale(): string;
}
