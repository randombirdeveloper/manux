<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Database\EntityManager;

class AuditApiController extends ApiController
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? app(EntityManager::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->query("SELECT * FROM audit_logs ORDER BY id DESC LIMIT 50");
        $logs = $stmt ? $stmt->fetchAll(\PDO::FETCH_ASSOC) : [];

        return $this->jsonResponse([
            'logs' => is_array($logs) ? $logs : [],
        ]);
    }
}
