<?php

declare(strict_types=1);

namespace App\View\DataBinding;

interface DataProviderInterface
{
    public function getName(): string;
    public function getData(array $params = []): array;
}

