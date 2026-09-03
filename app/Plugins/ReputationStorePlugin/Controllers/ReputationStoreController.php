<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\ReputationStorePlugin\Services\ReputationStoreService;

final class ReputationStoreController extends ApiController
{
    public function __construct(private readonly ReputationStoreService $service)
    {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $data = $this->service->dashboard($this->authenticatedUserId($request));
        return $this->jsonResponse([
            'reputation' => $data['user']->reputation,
            'quests' => array_map(static fn(object $quest): array => get_object_vars($quest), $data['quests']),
            'items' => array_map(static fn(object $item): array => get_object_vars($item), $data['items']),
            'streak' => get_object_vars($data['streak']),
            'purchases' => array_map(static fn(object $purchase): array => get_object_vars($purchase), $data['purchases']),
        ]);
    }

    public function purchase(Psr7Request $request, int $id): Psr7Response
    {
        $purchase = $this->service->purchase($this->authenticatedUserId($request), $id);
        return $this->jsonResponse(['purchase' => get_object_vars($purchase)], 201);
    }
}
