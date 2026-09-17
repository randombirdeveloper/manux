<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface MigrationContributorInterface
{
    public function migrations(): array;
}
