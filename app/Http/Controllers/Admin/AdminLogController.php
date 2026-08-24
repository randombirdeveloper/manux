<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AdminLogController extends ApiController
{
    public function logs(Psr7Request $request): Psr7Response
    {
        $logPath = __DIR__ . '/../../../storage/logs/app.log';
        $lines = [];
        if (file_exists($logPath)) {
            $lines = array_slice(file($logPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES), -100);
        }

        return $this->jsonResponse([
            'logs' => $lines,
        ]);
    }
}

