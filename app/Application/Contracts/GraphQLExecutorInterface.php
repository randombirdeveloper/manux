<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use Psr\Http\Message\ServerRequestInterface;

interface GraphQLExecutorInterface
{
    public function execute(string $query, array $variables, ServerRequestInterface $request): array;
}
