<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface MenuContributorInterface
{
    public function menuItems(): iterable;
}
