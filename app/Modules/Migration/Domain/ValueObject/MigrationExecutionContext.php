<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\ValueObject;

final class MigrationExecutionContext
{
    public function __construct(
        public readonly string $runUuid,
        public readonly int $tenantId,
        public readonly string $sourcePlatform,
        public readonly string $mode = 'one_off',
        public readonly bool $isDeltaPass = false,
        public readonly int $passNumber = 1,
        public readonly array $targetOptions = [],
        public readonly ?string $attachmentsDir = null,
        public readonly ?string $avatarsDir = null,
        public readonly string $scratchPrefix = '',
        public readonly bool $dryRun = false
    ) {
    }
}
