<?php

declare(strict_types=1);

namespace App\Core\Routing\Contracts;

interface RouteParameterTransformerInterface
{
    public function transform(string $pathTemplate, array $params): string;
}
