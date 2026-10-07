<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface SeoContributorInterface
{
    public function seo(): iterable;
}
