<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Core\Path;
use App\Database\Connection;
use App\Privacy\DataExportService;
use App\Queue\Job;

final class ExportUserDataJob extends Job
{
    public int|string $userId;
    public ?string $tenantId;
    public ?string $outputPath;

    public function __construct(int|string $userId = 0, ?string $tenantId = null, ?string $outputPath = null)
    {
        $this->userId = $userId;
        $this->tenantId = $tenantId;
        $this->outputPath = $outputPath;
        $this->queue = 'default';
    }

    public function handle(): void
    {
        $service = new DataExportService(Connection::getSharedInstance());
        $json = $service->toJson($this->userId, $this->tenantId);

        $exportDir = Path::storage('exports');
        if (!is_dir($exportDir)) {
            @mkdir($exportDir, 0755, true);
        }

        $targetFile = $this->outputPath ?? ($exportDir . '/export_' . $this->userId . '_' . time() . '.json');
        file_put_contents($targetFile, $json);
    }
}
