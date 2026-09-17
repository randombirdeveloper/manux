<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface AssetContributorInterface
{
    public function assets(): array;
}
