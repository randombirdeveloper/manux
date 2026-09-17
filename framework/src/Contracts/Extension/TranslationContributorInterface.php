<?php

declare(strict_types=1);

namespace Framework\Contracts\Extension;

interface TranslationContributorInterface
{
    public function translations(): iterable;
}
