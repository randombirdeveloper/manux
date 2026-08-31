<?php

declare(strict_types=1);

namespace App\Application\Contracts;

use App\Application\Data\HttpResponse;

interface HttpClientInterface
{
    public function request(string $method, string $url, array $headers = [], string $body = '', int $timeoutSeconds = 10): HttpResponse;
}
