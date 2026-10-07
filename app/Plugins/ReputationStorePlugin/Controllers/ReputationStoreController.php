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
            'quests' => array_map(static fn (object $quest): array => get_object_vars($quest), $data['quests']),
            'items' => array_map(static fn (object $item): array => get_object_vars($item), $data['items']),
            'streak' => get_object_vars($data['streak']),
            'purchases' => array_map(static fn (object $purchase): array => get_object_vars($purchase), $data['purchases']),
        ]);
    }

    public function purchase(Psr7Request $request, int $id): Psr7Response
    {
        $purchase = $this->service->purchase($this->authenticatedUserId($request), $id);
        return $this->jsonResponse(['purchase' => get_object_vars($purchase)], 201);
    }

    public function directPurchase(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $body = json_decode((string)$request->getBody(), true) ?? $request->getParsedBody() ?? [];
        $amount = (int)($body['amount'] ?? 1);
        if ($amount <= 0) {
            return $this->jsonError('errors.validation_failed', 422);
        }
        $lockFile = sys_get_temp_dir() . '/rep_lock_' . $userId;
        $fp = fopen($lockFile, 'c+');
        if ($fp === false || !flock($fp, LOCK_EX | LOCK_NB)) {
            if ($fp !== false) {
                fclose($fp);
            }
            return $this->jsonError('Concurrency conflict', 409);
        }

        try {
            if (!$this->service->deductPoints($userId, $amount)) {
                return $this->jsonError('plugins.reputation_store.insufficient_points', 400);
            }
            return $this->jsonResponse(['success' => true, 'deducted' => $amount], 200);
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public function balance(Psr7Request $request): Psr7Response
    {
        $userId = $this->authenticatedUserId($request);
        $data = $this->service->dashboard($userId);
        $reputation = (int)($data['user']->reputation ?? 0);
        return $this->jsonResponse(['balance' => $reputation], 200);
    }
}
