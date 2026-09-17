<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ViewContributorInterface
{
    public function views(): iterable;
}
