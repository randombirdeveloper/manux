<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\InstantSearchProviderInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class InstantSearchApiController extends ApiController
{
    private InstantSearchProviderInterface $provider;

    public function __construct(?InstantSearchProviderInterface $provider = null)
    {
        $this->provider = $provider ?? app(InstantSearchProviderInterface::class);
    }

    public function search(Psr7Request $request): Psr7Response
    {
        $queryParams = $request->getQueryParams();
        $q = (string)($queryParams['q'] ?? '');

        $payload = $this->provider->search($q);

        return $this->jsonResponse($payload);
    }
}
