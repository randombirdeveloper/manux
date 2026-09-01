<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Application\Contracts\AuditReaderInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AuditApiController extends ApiController
{
    private AuditReaderInterface $reader;

    public function __construct(?AuditReaderInterface $reader = null)
    {
        $this->reader = $reader ?? app(AuditReaderInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $logs = $this->reader->getLatestLogs(50);

        return $this->jsonResponse([
            'logs' => $logs,
        ]);
    }
}
