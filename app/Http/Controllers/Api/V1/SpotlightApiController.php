<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\SpotlightSearchProviderInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class SpotlightApiController extends ApiController
{
    private SpotlightSearchProviderInterface $spotlightProvider;

    public function __construct(?SpotlightSearchProviderInterface $spotlightProvider = null)
    {
        $this->spotlightProvider = $spotlightProvider ?? app(SpotlightSearchProviderInterface::class);
    }

    public function search(Psr7Request $request): Psr7Response
    {
        $query = trim((string)($request->getQueryParams()['q'] ?? ''));
        $results = $this->spotlightProvider->search($query);

        return $this->jsonResponse(['results' => $results]);
    }
}
