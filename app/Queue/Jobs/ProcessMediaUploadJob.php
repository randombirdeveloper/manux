<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Queue\Job;
use App\Storage\FilesystemInterface;
use App\Storage\LocalDriver;

class ProcessMediaUploadJob extends Job
{
    public function __construct(
        public string $filePath
    ) {}

    public function handle(): void
    {
        /** @var FilesystemInterface $fs */
        $fs = new LocalDriver();
        if ($fs->exists($this->filePath)) {
            // Processing media file (thumbnail generation, compression validation)
            $content = $fs->read($this->filePath);
            // Simulate processing confirmation
        }
    }
}
