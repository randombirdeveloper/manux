<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Modules\Discovery\Domain\Repository\ActivityItemRepositoryInterface;

class ActivityApiController extends ApiController
{
    private ActivityItemRepositoryInterface $activities;
    private Translator $translator;

    public function __construct(
        ?ActivityItemRepositoryInterface $activities = null,
        ?Translator $translator = null
    ) {
        $this->activities = $activities ?? app(ActivityItemRepositoryInterface::class);
        $this->translator = $translator ?? app(Translator::class);
    }

    public function getFeed(Psr7Request $request): Psr7Response
    {
        $params = $request->getQueryParams();
        $limit = isset($params['limit']) ? max(1, min(100, (int)$params['limit'])) : 20;
        $offset = isset($params['offset']) ? max(0, (int)$params['offset']) : 0;
        $tenantId = isset($params['tenant_id']) ? (string)$params['tenant_id'] : null;

        $items = $this->activities->getFeed($limit, $offset, $tenantId);
        $formatted = array_map(function ($item) {
            return [
                'id' => $item->id,
                'tenant_id' => $item->tenant_id,
                'user_id' => $item->user_id,
                'type' => $item->type,
                'subject_id' => $item->subject_id,
                'subject_type' => $item->subject_type,
                'data' => !empty($item->data) ? json_decode($item->data, true) : null,
                'visibility' => $item->visibility,
                'created_at' => $item->created_at,
            ];
        }, $items);

        return $this->jsonResponse([
            'status' => 'success',
            'data' => $formatted,
            'count' => count($formatted),
        ]);
    }

    public function getUserActivities(Psr7Request $request, int $userId): Psr7Response
    {
        $params = $request->getQueryParams();
        $limit = isset($params['limit']) ? max(1, min(100, (int)$params['limit'])) : 20;
        $offset = isset($params['offset']) ? max(0, (int)$params['offset']) : 0;
        $tenantId = isset($params['tenant_id']) ? (string)$params['tenant_id'] : null;

        $items = $this->activities->getUserActivities($userId, $limit, $offset, $tenantId);
        $formatted = array_map(function ($item) {
            return [
                'id' => $item->id,
                'tenant_id' => $item->tenant_id,
                'user_id' => $item->user_id,
                'type' => $item->type,
                'subject_id' => $item->subject_id,
                'subject_type' => $item->subject_type,
                'data' => !empty($item->data) ? json_decode($item->data, true) : null,
                'visibility' => $item->visibility,
                'created_at' => $item->created_at,
            ];
        }, $items);

        return $this->jsonResponse([
            'status' => 'success',
            'data' => $formatted,
            'count' => count($formatted),
        ]);
    }
}
