<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface MiddlewareContributorInterface
{
    public function middlewares(): iterable;
}
