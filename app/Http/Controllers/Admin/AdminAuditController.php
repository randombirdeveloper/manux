<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Domain\Entities\AuditLog;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AdminAuditController extends ApiController
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $logs = $this->em->findBy(AuditLog::class, [], ['id' => 'DESC'], 50);

        $items = array_map(function (AuditLog $a) {
            return [
                'id' => $a->id,
                'user_id' => $a->user_id,
                'action' => $a->action,
                'entity_type' => $a->entity_type,
                'entity_id' => $a->entity_id,
                'details' => json_decode($a->details ?? '{}', true),
                'created_at' => $a->created_at,
            ];
        }, $logs);

        return $this->jsonResponse(['data' => $items]);
    }
}

