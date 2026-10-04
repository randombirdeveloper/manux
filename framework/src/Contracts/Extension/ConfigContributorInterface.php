<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface ConfigContributorInterface
{
    public function configurations(): array;
}
