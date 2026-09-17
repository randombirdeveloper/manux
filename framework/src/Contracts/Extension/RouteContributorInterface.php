<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface RouteContributorInterface
{
    public function routes(): iterable;
}
